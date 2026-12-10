<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class AppSetting extends Model
{
    protected $table = 'app_settings';

    protected $fillable = ['key', 'value'];

    public static function getValue(string $key, mixed $default = null): mixed
    {
        try {
            if (!Schema::hasTable('app_settings')) {
                return $default;
            }
            $row = self::where('key', $key)->first();
            return $row !== null ? $row->value : $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }

    public static function setValue(string $key, mixed $value): void
    {
        self::updateOrCreate(
            ['key' => $key],
            ['value' => (string) $value]
        );
    }

    public static function trialConfig(): array
    {
        $enabled = filter_var(self::getValue('trial_enabled', '1'), FILTER_VALIDATE_BOOLEAN);
        $maxDevices = max(1, (int) self::getValue('trial_default_max_devices', 2));
        $durationDays = max(1, (int) self::getValue('trial_default_duration_days', 7));
        $whatsapp = trim((string) self::getValue('trial_upgrade_whatsapp', '6285814064274')) ?: '6285814064274';

        return [
            'enabled'       => $enabled,
            'max_devices'   => $maxDevices,
            'duration_days' => $durationDays,
            'whatsapp'      => $whatsapp,
        ];
    }

    public static function billingConfig(): array
    {
        $pricePerDevice = max(0, (int) self::getValue('billing_default_price_per_device', 20000));
        $graceDays = max(0, (int) self::getValue('billing_default_grace_days', 3));
        $reminderDays = max(1, (int) self::getValue('billing_reminder_days_before', 7));
        $suspendAfterGrace = max(1, (int) self::getValue('billing_suspend_days_after_grace', 4));
        $paymentInfo = trim((string) self::getValue(
            'billing_payment_info',
            'Transfer Bank / QRIS — Silakan hubungi Admin KitaPantau via WhatsApp untuk nomor rekening pembayaran.'
        ));
        $whatsapp = trim((string) self::getValue('trial_upgrade_whatsapp', '6285814064274')) ?: '6285814064274';

        return [
            'price_per_device'    => $pricePerDevice,
            'grace_days'          => $graceDays,
            'reminder_days'       => $reminderDays,
            'suspend_after_grace' => $suspendAfterGrace,
            'payment_info'        => $paymentInfo,
            'whatsapp'            => $whatsapp,
        ];
    }
}
