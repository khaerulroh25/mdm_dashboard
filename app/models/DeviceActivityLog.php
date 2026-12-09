<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeviceActivityLog extends Model
{
    protected $fillable = [
        'device_id',
        'branch_id',
        'category',
        'event_type',
        'severity',
        'title',
        'description',
        'metadata',
        'event_fingerprint',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'metadata'    => 'array',
            'occurred_at' => 'datetime',
        ];
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class, 'device_id', 'device_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function getCategoryLabelAttribute(): string
    {
        return match ($this->category) {
            'security' => 'Keamanan & Reset',
            'sim'      => 'SIM & Jaringan',
            'power'    => 'Daya & Reboot',
            'location' => 'Lokasi GPS',
            'app'      => 'Aplikasi',
            'admin'    => 'Aksi Admin',
            default    => ucfirst($this->category),
        };
    }

    public function getIconClassAttribute(): string
    {
        return match ($this->event_type) {
            'FORCE_REBOOT_SUSPECTED'      => 'bi-shield-exclamation',
            'DEVICE_WIPED_OR_REMOVED'     => 'bi-exclamation-octagon-fill',
            'SUDDEN_OFFLINE_HIGH_BATTERY' => 'bi-wifi-off',
            'SIM_REMOVED'                 => 'bi-sim-slash-fill',
            'SIM_CHANGED'                 => 'bi-sim-fill',
            'SIM_INSERTED'                => 'bi-sim-fill',
            'INTERNET_LOST'               => 'bi-wifi-off',
            'INTERNET_RESTORED'           => 'bi-wifi',
            'WIFI_ENABLED'                => 'bi-wifi',
            'WIFI_DISABLED'               => 'bi-wifi-off',
            'MOBILE_DATA_ENABLED'         => 'bi-reception-4',
            'MOBILE_DATA_DISABLED'        => 'bi-reception-0',
            'NETWORK_CHANGED'             => 'bi-arrow-left-right',
            'AIRPLANE_MODE_ON'            => 'bi-airplane-fill',
            'BOOT_COMPLETED'              => 'bi-power',
            'SHUTDOWN'                    => 'bi-plug-fill',
            'BATTERY_LOW'                 => 'bi-battery',
            'POWER_CONNECTED'             => 'bi-battery-charging',
            'POWER_DISCONNECTED'          => 'bi-battery-half',
            'LOCATION_UPDATE'             => 'bi-geo-alt-fill',
            'APP_USED'                    => 'bi-app-indicator',
            'POLICY_CHANGED'              => 'bi-shield-lock-fill',
            'COMMAND_SENT'                => 'bi-terminal-fill',
            default                       => 'bi-activity',
        };
    }

    public function getBadgeClassAttribute(): string
    {
        return match ($this->severity) {
            'danger'  => 'bg-danger bg-opacity-10 text-danger border border-danger-subtle',
            'warning' => 'bg-warning bg-opacity-15 text-dark border border-warning-subtle',
            'success' => 'bg-success bg-opacity-10 text-success border border-success-subtle',
            default   => 'bg-teal-subtle text-teal border border-teal-subtle',
        };
    }

    public function getDotColorClassAttribute(): string
    {
        return match ($this->severity) {
            'danger'  => 'bg-danger text-white',
            'warning' => 'bg-warning text-dark',
            'success' => 'bg-success text-white',
            default   => 'bg-teal-subtle text-teal border border-teal-subtle',
        };
    }
}
