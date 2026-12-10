<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Branch extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'contact_phone',
        'address',
        'enterprise_id',
        'default_policy_id',
        'is_active',
        'is_trial',
        'max_devices',
        'trial_ends_at',
        'billing_type',
        'billing_price',
        'subscription_ends_at',
        'billing_grace_days',
    ];

    protected function casts(): array
    {
        return [
            'is_active'            => 'boolean',
            'is_trial'             => 'boolean',
            'max_devices'          => 'integer',
            'trial_ends_at'        => 'datetime',
            'billing_price'        => 'integer',
            'subscription_ends_at' => 'datetime',
            'billing_grace_days'   => 'integer',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'branch_id');
    }

    public function devices(): HasMany
    {
        return $this->hasMany(Device::class, 'branch_id');
    }

    public function activeDevices(): HasMany
    {
        return $this->hasMany(Device::class, 'branch_id')->where('state', '!=', 'DELETED');
    }

    /**
     * Billable active installment devices (excludes DELETED and settled 'Lunas' devices).
     */
    public function billableDevices(): HasMany
    {
        return $this->hasMany(Device::class, 'branch_id')
            ->where('state', '!=', 'DELETED')
            ->where(function ($q) {
                $q->whereNull('policy_id')->orWhere('policy_id', '!=', 'Lunas');
            });
    }

    public function payments(): HasMany
    {
        return $this->hasMany(BranchPayment::class, 'branch_id')->latest('paid_at');
    }

    public function enterprise(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Enterprise::class, 'enterprise_id');
    }

    public function getEffectiveEnterpriseId(): string
    {
        return $this->enterprise?->enterprise_id
            ?? Enterprise::getActiveEnterprise()?->enterprise_id
            ?? config('amapi.enterprise_id');
    }

    public function getEffectivePolicyId(): string
    {
        return $this->default_policy_id ?: 'Mode_kiosk';
    }

    public function isTrialExpired(): bool
    {
        return $this->is_trial && $this->trial_ends_at !== null && $this->trial_ends_at->isPast();
    }

    public function trialDaysRemaining(): int
    {
        if (!$this->is_trial || !$this->trial_ends_at) {
            return 0;
        }
        $diffHours = now()->diffInHours($this->trial_ends_at, false);
        if ($diffHours <= 0) {
            return 0;
        }
        return (int) ceil($diffHours / 24);
    }

    public function hasReachedDeviceQuota(): bool
    {
        if ($this->max_devices === null) {
            return false;
        }
        return $this->activeDevices()->count() >= $this->max_devices;
    }

    public function remainingDeviceQuota(): ?int
    {
        if ($this->max_devices === null) {
            return null;
        }
        return max(0, $this->max_devices - $this->activeDevices()->count());
    }

    /**
     * Calculate current monthly bill for this branch (per-device Rp 20.000 default or flat).
     */
    public function calculateCurrentBill(?int $preloadedBillableCount = null): array
    {
        $cfg = AppSetting::billingConfig();
        $type = $this->billing_type ?: 'per_device';
        $unitPrice = $this->billing_price !== null ? (int) $this->billing_price : $cfg['price_per_device'];
        $devicesCount = $preloadedBillableCount !== null
            ? $preloadedBillableCount
            : (isset($this->billable_devices_count) ? (int) $this->billable_devices_count : $this->billableDevices()->count());

        $total = $type === 'flat' ? $unitPrice : ($devicesCount * $unitPrice);

        return [
            'type'            => $type,
            'devices_count'   => $devicesCount,
            'unit_price'      => $unitPrice,
            'total_amount'    => $total,
            'formatted_unit'  => 'Rp ' . number_format($unitPrice, 0, ',', '.'),
            'formatted_total' => 'Rp ' . number_format($total, 0, ',', '.'),
        ];
    }

    /**
     * Evaluate 4-stage billing status for non-trial branches:
     * active -> reminder (H-7..H-0) -> grace (H+1..H+3) -> restricted (H+4..H+7) -> suspended (>H+7)
     */
    public function getBillingStage(): array
    {
        if ($this->is_trial) {
            return [
                'stage'          => 'trial',
                'label'          => $this->isTrialExpired() ? 'Trial Expired' : 'Mode Trial',
                'days_remaining' => $this->trialDaysRemaining(),
                'overdue_days'   => 0,
                'grace_days'     => 0,
                'due_date'       => $this->trial_ends_at,
                'is_restricted'  => $this->isTrialExpired(),
                'is_suspended'   => false,
            ];
        }

        $cfg = AppSetting::billingConfig();
        $graceDays = $this->billing_grace_days !== null ? (int) $this->billing_grace_days : $cfg['grace_days'];
        $reminderDays = $cfg['reminder_days'];
        $suspendAfterGrace = $cfg['suspend_after_grace'];

        if (!$this->subscription_ends_at) {
            return [
                'stage'          => 'unscheduled',
                'label'          => 'Belum Diset',
                'days_remaining' => null,
                'overdue_days'   => 0,
                'grace_days'     => $graceDays,
                'due_date'       => null,
                'is_restricted'  => false,
                'is_suspended'   => false,
            ];
        }

        $due = $this->subscription_ends_at;
        $now = now();
        $tz = 'Asia/Jakarta';
        $todayStart = $now->copy()->timezone($tz)->startOfDay();
        $dueDayStart = $due->copy()->timezone($tz)->startOfDay();

        if ($now->lte($due)) {
            $daysLeft = max(0, (int) $todayStart->diffInDays($dueDayStart, false));
            if ($daysLeft <= $reminderDays) {
                return [
                    'stage'          => 'reminder',
                    'label'          => $daysLeft <= 0 ? 'Jatuh Tempo Hari Ini' : "H-{$daysLeft} Jatuh Tempo",
                    'days_remaining' => $daysLeft,
                    'overdue_days'   => 0,
                    'grace_days'     => $graceDays,
                    'due_date'       => $due,
                    'is_restricted'  => false,
                    'is_suspended'   => false,
                ];
            }

            return [
                'stage'          => 'active',
                'label'          => 'Lunas / Aktif',
                'days_remaining' => $daysLeft,
                'overdue_days'   => 0,
                'grace_days'     => $graceDays,
                'due_date'       => $due,
                'is_restricted'  => false,
                'is_suspended'   => false,
            ];
        }

        $overdueDays = max(1, (int) $dueDayStart->diffInDays($todayStart));

        if ($overdueDays <= $graceDays) {
            $graceLeft = max(0, $graceDays - $overdueDays + 1);
            return [
                'stage'           => 'grace',
                'label'           => "Tenggang (H+{$overdueDays})",
                'days_remaining'  => 0,
                'overdue_days'    => $overdueDays,
                'grace_days'      => $graceDays,
                'grace_days_left' => $graceLeft,
                'due_date'        => $due,
                'is_restricted'   => false,
                'is_suspended'    => false,
            ];
        }

        if ($overdueDays <= ($graceDays + $suspendAfterGrace)) {
            $daysToSuspend = max(1, ($graceDays + $suspendAfterGrace) - $overdueDays + 1);
            return [
                'stage'           => 'restricted',
                'label'           => "Fitur Terkunci (H+{$overdueDays})",
                'days_remaining'  => 0,
                'overdue_days'    => $overdueDays,
                'grace_days'      => $graceDays,
                'days_to_suspend' => $daysToSuspend,
                'due_date'        => $due,
                'is_restricted'   => true,
                'is_suspended'    => false,
            ];
        }

        return [
            'stage'          => 'suspended',
            'label'          => "Ditangguhkan (H+{$overdueDays})",
            'days_remaining' => 0,
            'overdue_days'   => $overdueDays,
            'grace_days'     => $graceDays,
            'due_date'       => $due,
            'is_restricted'  => true,
            'is_suspended'   => true,
        ];
    }

    /**
     * Build a ready-to-send WhatsApp billing reminder link for Superadmin -> Branch Admin.
     */
    public function getWhatsappBillingReminderUrl(?int $preloadedBillableCount = null): ?string
    {
        $phone = Device::formatWhatsappPhone($this->contact_phone);
        if (!$phone) {
            return null;
        }

        $bill = $this->calculateCurrentBill($preloadedBillableCount);
        $cfg = AppSetting::billingConfig();
        $dueStr = $this->subscription_ends_at
            ? $this->subscription_ends_at->timezone('Asia/Jakarta')->format('d M Y')
            : now()->addDays(7)->timezone('Asia/Jakarta')->format('d M Y');

        $rincian = $bill['type'] === 'flat'
            ? "Paket Bulanan Flat: *{$bill['formatted_total']}*"
            : "{$bill['devices_count']} perangkat aktif × {$bill['formatted_unit']} = *{$bill['formatted_total']}*";

        $msg = "Halo Admin *{$this->name}* ({$this->code}),\n\n"
             . "Berikut informasi tagihan langganan platform *KitaPantau MDM*:\n"
             . "• Rincian: {$rincian}\n"
             . "• Jatuh Tempo: *{$dueStr}*\n\n"
             . "*Info Pembayaran:*\n{$cfg['payment_info']}\n\n"
             . "Mohon mengirimkan bukti transfer agar masa aktif cabang segera kami perpanjang +30 hari. Terima kasih atas kerja samanya.";

        return "https://wa.me/{$phone}?text=" . rawurlencode($msg);
    }

    /**
     * Build a WhatsApp payment confirmation link for Branch Admin -> KitaPantau Admin.
     */
    public function getWhatsappConfirmPaymentUrl(?int $preloadedBillableCount = null): string
    {
        $bill = $this->calculateCurrentBill($preloadedBillableCount);
        $cfg = AppSetting::billingConfig();
        $msg = "Halo Admin KitaPantau, saya dari cabang *{$this->name}* ({$this->code}) ingin konfirmasi pembayaran tagihan langganan sebesar *{$bill['formatted_total']}* ({$bill['devices_count']} perangkat aktif).";
        return "https://wa.me/{$cfg['whatsapp']}?text=" . rawurlencode($msg);
    }

    /**
     * Automatically generate a unique, human-readable branch code from the branch name.
     */
    public static function generateCode(string $name): string
    {
        $cleaned = preg_replace('/^(cabang|kantor|unit|wilayah|area)\s+/i', '', trim($name));
        $cleaned = preg_replace('/[^a-zA-Z0-9\s]/', ' ', $cleaned);
        $words = array_values(array_filter(explode(' ', strtoupper(trim($cleaned)))));

        if (empty($words)) {
            $base = 'CBG';
        } elseif (count($words) === 1) {
            $word = $words[0];
            $consonants = $word[0] . preg_replace('/[AEIOU]/', '', substr($word, 1));
            $base = substr($consonants, 0, 3);
            if (strlen($base) < 3) {
                $base = substr($word, 0, 3);
            }
        } else {
            $firstWord = $words[0];
            $consonants = $firstWord[0] . preg_replace('/[AEIOU]/', '', substr($firstWord, 1));
            $firstPart = substr($consonants, 0, 3);
            if (strlen($firstPart) < 3) {
                $firstPart = substr($firstWord, 0, 3);
            }
            $initials = '';
            for ($i = 1; $i < count($words); $i++) {
                $initials .= substr($words[$i], 0, 1);
            }
            $base = $firstPart . '-' . substr($initials, 0, 3);
        }

        $base = strtoupper($base);
        $code = $base;
        $counter = 2;

        while (self::where('code', $code)->exists()) {
            $code = "{$base}-{$counter}";
            $counter++;
        }

        return $code;
    }
}
