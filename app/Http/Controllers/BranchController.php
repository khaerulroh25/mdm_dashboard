<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\AppSetting;
use App\Models\Branch;
use App\Models\BranchPayment;
use App\Models\Enterprise;
use App\Models\Policy;
use App\Models\AuditLog;

class BranchController extends Controller
{
    /**
     * Display a listing of master branches, global trial & billing configuration.
     */
    public function index()
    {
        $branches = Branch::with(['enterprise'])->withCount([
            'devices',
            'devices as active_devices_count' => function ($q) {
                $q->where('state', '!=', 'DELETED');
            },
            'devices as billable_devices_count' => function ($q) {
                $q->where('state', '!=', 'DELETED')
                  ->where(function ($sub) {
                      $sub->whereNull('policy_id')->orWhere('policy_id', '!=', 'Lunas');
                  });
            },
            'users',
        ])->orderByDesc('is_trial')->orderBy('name')->paginate(15);

        $trialConfig = AppSetting::trialConfig();
        $billingConfig = AppSetting::billingConfig();

        return view('branches.index', compact('branches', 'trialConfig', 'billingConfig'));
    }

    /**
     * Stage 4 Billing Suspended page for overdue branch accounts.
     */
    public function billingSuspended()
    {
        $user = auth()->user();
        if (!$user || !$user->isBranchScoped() || !$user->branch) {
            return redirect()->route('dashboard');
        }

        $branch = $user->branch;
        $billingStage = $branch->getBillingStage();

        if (!$billingStage['is_suspended']) {
            return redirect()->route('dashboard');
        }

        $bill = $branch->calculateCurrentBill();
        $billingConfig = AppSetting::billingConfig();
        $waConfirmUrl = $branch->getWhatsappConfirmPaymentUrl($bill['devices_count']);

        return view('billing.suspended', compact('branch', 'billingStage', 'bill', 'billingConfig', 'waConfirmUrl'));
    }

    /**
     * Update global dynamic Trial ("Coba Gratis") defaults.
     */
    public function updateTrialSettings(Request $request)
    {
        $validated = $request->validate([
            'trial_enabled'               => ['nullable', 'boolean'],
            'trial_default_max_devices'   => ['required', 'integer', 'min:1', 'max:100'],
            'trial_default_duration_days' => ['required', 'integer', 'min:1', 'max:365'],
            'trial_upgrade_whatsapp'      => ['required', 'string', 'min:8', 'max:30'],
        ]);

        $enabled = $request->boolean('trial_enabled') ? '1' : '0';
        $waClean = preg_replace('/[^0-9]/', '', $validated['trial_upgrade_whatsapp']);
        if (str_starts_with($waClean, '0')) {
            $waClean = '62' . substr($waClean, 1);
        }

        AppSetting::setValue('trial_enabled', $enabled);
        AppSetting::setValue('trial_default_max_devices', (int) $validated['trial_default_max_devices']);
        AppSetting::setValue('trial_default_duration_days', (int) $validated['trial_default_duration_days']);
        AppSetting::setValue('trial_upgrade_whatsapp', $waClean ?: '6285814064274');

        AuditLog::log('UPDATE_TRIAL_SETTINGS', 'System', 'trial', [
            'trial_enabled'               => $enabled === '1',
            'trial_default_max_devices'   => (int) $validated['trial_default_max_devices'],
            'trial_default_duration_days' => (int) $validated['trial_default_duration_days'],
            'trial_upgrade_whatsapp'      => $waClean,
        ]);

        return back()->with(
            'success',
            "Pengaturan Coba Gratis diperbarui: Default <strong>{$validated['trial_default_max_devices']} perangkat</strong> selama <strong>{$validated['trial_default_duration_days']} hari</strong> (Status: " . ($enabled === '1' ? 'Aktif' : 'Nonaktif') . ")."
        );
    }

    /**
     * Update global dynamic Billing defaults (Rp 20.000/device, 3-day grace period, payment info).
     */
    public function updateBillingSettings(Request $request)
    {
        $validated = $request->validate([
            'billing_default_price_per_device' => ['required', 'integer', 'min:0', 'max:10000000'],
            'billing_default_grace_days'       => ['required', 'integer', 'min:0', 'max:30'],
            'billing_reminder_days_before'     => ['required', 'integer', 'min:1', 'max:30'],
            'billing_suspend_days_after_grace' => ['required', 'integer', 'min:1', 'max:30'],
            'billing_payment_info'             => ['required', 'string', 'max:1000'],
        ]);

        AppSetting::setValue('billing_default_price_per_device', (int) $validated['billing_default_price_per_device']);
        AppSetting::setValue('billing_default_grace_days', (int) $validated['billing_default_grace_days']);
        AppSetting::setValue('billing_reminder_days_before', (int) $validated['billing_reminder_days_before']);
        AppSetting::setValue('billing_suspend_days_after_grace', (int) $validated['billing_suspend_days_after_grace']);
        AppSetting::setValue('billing_payment_info', trim($validated['billing_payment_info']));

        AuditLog::log('UPDATE_BILLING_SETTINGS', 'System', 'billing', $validated);

        $fmtPrice = 'Rp ' . number_format((int) $validated['billing_default_price_per_device'], 0, ',', '.');

        return back()->with(
            'success',
            "Pengaturan Tagihan diperbarui: Tarif default <strong>{$fmtPrice}/perangkat</strong>, masa tenggang <strong>{$validated['billing_default_grace_days']} hari</strong>, pengingat mulai <strong>H-{$validated['billing_reminder_days_before']}</strong>."
        );
    }

    /**
     * Activate first billing due date (e.g. +7 days soft reminder) for existing unpaid branches.
     */
    public function startBilling(Request $request, $id)
    {
        $branch = Branch::findOrFail($id);
        $days = max(0, min(60, (int) $request->input('days', 7)));
        $dueDate = now()->addDays($days)->endOfDay();

        $branch->update([
            'is_trial'             => false,
            'trial_ends_at'        => null,
            'subscription_ends_at' => $dueDate,
        ]);

        AuditLog::log('START_BRANCH_BILLING', 'Branch', (string) $branch->id, [
            'code'                 => $branch->code,
            'subscription_ends_at' => $dueDate->toDateTimeString(),
        ]);

        return back()->with(
            'success',
            "Jadwal tagihan cabang <strong>{$branch->name}</strong> diaktifkan dengan jatuh tempo <strong>{$dueDate->timezone('Asia/Jakarta')->format('d M Y')}</strong>. Banner pengingat halus otomatis tampil di dashboard cabang."
        );
    }

    /**
     * Record a verified payment and extend branch subscription (+30 days default).
     */
    public function recordPayment(Request $request, $id)
    {
        $branch = Branch::findOrFail($id);

        $validated = $request->validate([
            'extend_days'    => ['nullable', 'integer', 'min:1', 'max:365'],
            'total_amount'   => ['nullable', 'integer', 'min:0'],
            'payment_method' => ['nullable', 'string', 'max:80'],
            'notes'          => ['nullable', 'string', 'max:500'],
        ]);

        $extendDays = (int) ($validated['extend_days'] ?? 30);
        $bill = $branch->calculateCurrentBill();
        $amount = $request->filled('total_amount') ? (int) $validated['total_amount'] : $bill['total_amount'];

        $periodStart = ($branch->subscription_ends_at && $branch->subscription_ends_at->isFuture())
            ? $branch->subscription_ends_at->copy()
            : now();
        $periodEnd = $periodStart->copy()->addDays($extendDays)->endOfDay();

        $payment = BranchPayment::create([
            'branch_id'              => $branch->id,
            'recorded_by_user_id'    => auth()->id(),
            'invoice_number'         => BranchPayment::generateInvoiceNumber(),
            'billing_type'           => $bill['type'],
            'billable_devices_count' => $bill['devices_count'],
            'unit_price'             => $bill['unit_price'],
            'total_amount'           => $amount,
            'period_start'           => $periodStart,
            'period_end'             => $periodEnd,
            'payment_method'         => trim((string) ($validated['payment_method'] ?? 'Transfer Bank')),
            'notes'                  => $validated['notes'] ?? null,
            'paid_at'                => now(),
        ]);

        $branch->update([
            'is_trial'             => false,
            'trial_ends_at'        => null,
            'max_devices'          => $branch->is_trial ? null : $branch->max_devices,
            'is_active'            => true,
            'subscription_ends_at' => $periodEnd,
        ]);

        AuditLog::log('RECORD_BRANCH_PAYMENT', 'Branch', (string) $branch->id, [
            'invoice_number' => $payment->invoice_number,
            'devices_count'  => $bill['devices_count'],
            'total_amount'   => $amount,
            'period_end'     => $periodEnd->toDateTimeString(),
        ]);

        $fmtAmt = 'Rp ' . number_format($amount, 0, ',', '.');

        return back()->with(
            'success',
            "Pembayaran <strong>{$payment->invoice_number}</strong> ({$fmtAmt}) untuk <strong>{$branch->name}</strong> tercatat! Masa aktif diperpanjang hingga <strong>{$periodEnd->timezone('Asia/Jakarta')->format('d M Y')}</strong>."
        );
    }

    /**
     * One-click upgrade a trial branch into a full active non-trial branch (+30 days).
     */
    public function upgradeFromTrial($id)
    {
        $branch = Branch::findOrFail($id);
        $dueDate = now()->addDays(30)->endOfDay();

        $branch->update([
            'is_trial'             => false,
            'trial_ends_at'        => null,
            'max_devices'          => null,
            'is_active'            => true,
            'subscription_ends_at' => $dueDate,
        ]);

        AuditLog::log('UPGRADE_TRIAL_BRANCH', 'Branch', (string) $branch->id, [
            'code'                 => $branch->code,
            'name'                 => $branch->name,
            'subscription_ends_at' => $dueDate->toDateTimeString(),
        ]);

        return back()->with('success', "Cabang <strong>{$branch->name} ({$branch->code})</strong> berhasil di-upgrade ke akun penuh (Non-Trial, aktif s/d <strong>{$dueDate->timezone('Asia/Jakarta')->format('d M Y')}</strong>)!");
    }

    /**
     * Show the form for creating a new branch.
     */
    public function create()
    {
        $enterprises = Enterprise::orderByDesc('is_active')->orderBy('name')->get();
        $policies = Policy::where('policy_id', '!=', 'Lunas')->get();
        $trialConfig = AppSetting::trialConfig();

        return view('branches.create', compact('enterprises', 'policies', 'trialConfig'));
    }

    /**
     * Store a newly created branch in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'code'              => ['nullable', 'string', 'alpha_dash', 'max:30', 'unique:branches,code'],
            'name'              => ['required', 'string', 'max:150'],
            'contact_phone'     => ['nullable', 'string', 'max:50'],
            'address'           => ['nullable', 'string', 'max:500'],
            'enterprise_id'     => ['nullable', 'exists:enterprises,id'],
            'default_policy_id' => ['nullable', 'string', 'max:100'],
            'is_active'         => ['nullable', 'boolean'],
            'is_trial'          => ['nullable', 'boolean'],
            'max_devices'       => ['nullable', 'integer', 'min:1', 'max:10000'],
            'trial_ends_at'     => ['nullable', 'date'],
        ]);

        $code = !empty($validated['code'])
            ? strtoupper(trim($validated['code']))
            : Branch::generateCode($validated['name']);

        $isTrial = $request->boolean('is_trial', false);
        $trialConfig = AppSetting::trialConfig();
        $maxDevices = !empty($validated['max_devices'])
            ? (int) $validated['max_devices']
            : ($isTrial ? $trialConfig['max_devices'] : null);
        $trialEndsAt = !empty($validated['trial_ends_at'])
            ? Carbon::parse($validated['trial_ends_at'])->endOfDay()
            : ($isTrial ? now()->addDays($trialConfig['duration_days']) : null);

        $branch = Branch::create([
            'code'              => $code,
            'name'              => trim($validated['name']),
            'contact_phone'     => $validated['contact_phone'] ?? null,
            'address'           => $validated['address'] ?? null,
            'enterprise_id'     => $validated['enterprise_id'] ?? null,
            'default_policy_id' => $validated['default_policy_id'] ?? 'Mode_kiosk',
            'is_active'         => $request->boolean('is_active', true),
            'is_trial'          => $isTrial,
            'max_devices'       => $maxDevices,
            'trial_ends_at'     => $trialEndsAt,
        ]);

        AuditLog::log('CREATE_BRANCH', 'Branch', (string) $branch->id, [
            'code'              => $branch->code,
            'name'              => $branch->name,
            'enterprise_id'     => $branch->enterprise_id,
            'default_policy_id' => $branch->default_policy_id,
            'is_trial'          => $branch->is_trial,
            'max_devices'       => $branch->max_devices,
            'trial_ends_at'     => $branch->trial_ends_at?->toDateTimeString(),
        ]);

        return redirect()->route('branches.index')
            ->with('success', "Cabang <strong>{$branch->name}</strong> berhasil dibuat dengan kode otomatis <strong>{$branch->code}</strong>!");
    }

    /**
     * Show the form for editing the specified branch.
     */
    public function edit($id)
    {
        $branch = Branch::with(['enterprise', 'payments.recordedBy'])->withCount([
            'devices',
            'devices as active_devices_count' => function ($q) {
                $q->where('state', '!=', 'DELETED');
            },
            'devices as billable_devices_count' => function ($q) {
                $q->where('state', '!=', 'DELETED')
                  ->where(function ($sub) {
                      $sub->whereNull('policy_id')->orWhere('policy_id', '!=', 'Lunas');
                  });
            },
            'users',
        ])->findOrFail($id);

        $enterprises = Enterprise::orderByDesc('is_active')->orderBy('name')->get();
        $policies = Policy::where('policy_id', '!=', 'Lunas')->get();
        $billingConfig = AppSetting::billingConfig();

        return view('branches.edit', compact('branch', 'enterprises', 'policies', 'billingConfig'));
    }

    /**
     * Update the specified branch in storage.
     */
    public function update(Request $request, $id)
    {
        $branch = Branch::findOrFail($id);

        $validated = $request->validate([
            'name'                 => ['required', 'string', 'max:150'],
            'contact_phone'        => ['nullable', 'string', 'max:50'],
            'address'              => ['nullable', 'string', 'max:500'],
            'enterprise_id'        => ['nullable', 'exists:enterprises,id'],
            'default_policy_id'    => ['nullable', 'string', 'max:100'],
            'is_active'            => ['nullable', 'boolean'],
            'is_trial'             => ['nullable', 'boolean'],
            'max_devices'          => ['nullable', 'integer', 'min:1', 'max:10000'],
            'trial_ends_at'        => ['nullable', 'date'],
            'billing_type'         => ['nullable', 'string', 'in:per_device,flat'],
            'billing_price'        => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'subscription_ends_at' => ['nullable', 'date'],
            'billing_grace_days'   => ['nullable', 'integer', 'min:0', 'max:30'],
        ]);

        $isTrial = $request->boolean('is_trial', false);
        $maxDevices = $request->filled('max_devices') ? (int) $validated['max_devices'] : null;
        $trialEndsAt = $isTrial
            ? ($request->filled('trial_ends_at') ? Carbon::parse($validated['trial_ends_at'])->endOfDay() : ($branch->trial_ends_at ?? now()->addDays(AppSetting::trialConfig()['duration_days'])))
            : null;
        $subEndsAt = $request->filled('subscription_ends_at')
            ? Carbon::parse($validated['subscription_ends_at'])->endOfDay()
            : null;

        $branch->update([
            'name'                 => trim($validated['name']),
            'contact_phone'        => $validated['contact_phone'] ?? null,
            'address'              => $validated['address'] ?? null,
            'enterprise_id'        => $validated['enterprise_id'] ?? null,
            'default_policy_id'    => $validated['default_policy_id'] ?? 'Mode_kiosk',
            'is_active'            => $request->boolean('is_active', false),
            'is_trial'             => $isTrial,
            'max_devices'          => $maxDevices,
            'trial_ends_at'        => $trialEndsAt,
            'billing_type'         => $validated['billing_type'] ?? 'per_device',
            'billing_price'        => $request->filled('billing_price') ? (int) $validated['billing_price'] : null,
            'subscription_ends_at' => $subEndsAt,
            'billing_grace_days'   => $request->filled('billing_grace_days') ? (int) $validated['billing_grace_days'] : null,
        ]);

        AuditLog::log('UPDATE_BRANCH', 'Branch', (string) $branch->id, [
            'code'                 => $branch->code,
            'name'                 => $branch->name,
            'is_active'            => $branch->is_active,
            'is_trial'             => $branch->is_trial,
            'max_devices'          => $branch->max_devices,
            'billing_type'         => $branch->billing_type,
            'billing_price'        => $branch->billing_price,
            'subscription_ends_at' => $branch->subscription_ends_at?->toDateTimeString(),
        ]);

        return redirect()->route('branches.index')
            ->with('success', "Data cabang <strong>{$branch->name} ({$branch->code})</strong> berhasil diperbarui!");
    }

    /**
     * Remove the specified branch from storage.
     */
    public function destroy($id)
    {
        $branch = Branch::withCount(['devices', 'users'])->findOrFail($id);

        if ($branch->devices_count > 0 || $branch->users_count > 0) {
            return back()->with(
                'error',
                "Cabang <strong>{$branch->name}</strong> tidak dapat dihapus karena masih memiliki <strong>{$branch->devices_count} perangkat</strong> dan <strong>{$branch->users_count} pengguna</strong> yang tertaut. Pindahkan perangkat/pengguna terlebih dahulu."
            );
        }

        $branchName = "{$branch->name} ({$branch->code})";
        $branch->delete();

        AuditLog::log('DELETE_BRANCH', 'Branch', (string) $id, ['branch' => $branchName]);

        return redirect()->route('branches.index')
            ->with('success', "Cabang <strong>{$branchName}</strong> berhasil dihapus.");
    }
}
