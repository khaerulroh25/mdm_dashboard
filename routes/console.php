<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Models\Device;
use App\Models\DeviceActivityLog;
use App\Models\DeviceCommand;
use App\Services\DeviceActivityLogger;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

Artisan::command('mdm:prune-activity-logs', function () {
    $deleted = DeviceActivityLog::where('occurred_at', '<', now()->subDays(30))->delete();
    $this->info("Pruned {$deleted} device activity logs older than 30 days.");
})->purpose('Delete device activity logs older than 30 days');

Artisan::command('mdm:backfill-device-activities', function () {
    $logger = app(DeviceActivityLogger::class);
    $devices = Device::all();
    $count = 0;

    foreach ($devices as $device) {
        $raw = $device->raw_device_data ?? [];

        // 1. Backfill AMAPI powerManagementEvents
        $logger->logFromAmapiSync($device, $raw);

        // 2. Backfill latest known GPS location
        if ($device->latitude !== null && $device->longitude !== null && $device->location_updated_at) {
            $fp = sha1('backfill:loc:' . $device->location_updated_at->toIso8601String());
            $batt = $device->battery_level;
            $desc = sprintf('Koordinat %.5f, %.5f', $device->latitude, $device->longitude)
                . ($device->location_accuracy ? ' • Akurasi ±' . round($device->location_accuracy, 1) . ' m' : '')
                . ($batt !== null ? " • Baterai {$batt}%" : '');
            $logger->record(
                $device,
                'location',
                'LOCATION_UPDATE',
                'Check-In Online & Lokasi GPS',
                $desc,
                'info',
                [
                    'latitude'      => $device->latitude,
                    'longitude'     => $device->longitude,
                    'accuracy'      => $device->location_accuracy,
                    'battery_level' => $batt,
                ],
                $device->location_updated_at,
                $fp
            );
        }

        // 3. Backfill lastAppUsage if present
        if (!empty($raw['lastAppUsage']['package_name'])) {
            $app = $raw['lastAppUsage'];
            $appAt = !empty($app['updated_at']) ? \Carbon\Carbon::parse($app['updated_at']) : ($device->location_updated_at ?? now());
            $fp = sha1('backfill:app:' . $app['package_name'] . ':' . $appAt->format('Y-m-d-H'));
            $logger->record(
                $device,
                'app',
                'APP_USED',
                'Membuka Aplikasi: ' . ($app['app_name'] ?? $app['package_name']),
                'Package: ' . $app['package_name'],
                'info',
                ['package_name' => $app['package_name'], 'app_name' => $app['app_name'] ?? $app['package_name']],
                $appAt,
                $fp
            );
        }

        // 4. Backfill DeviceCommand history (last 30 days)
        $cmds = DeviceCommand::with('issuedBy')
            ->where('device_id', $device->device_id)
            ->where('created_at', '>=', now()->subDays(30))
            ->get();
        foreach ($cmds as $cmd) {
            $actor = $cmd->issuedBy?->name ?? $cmd->issuedBy?->username ?? 'System';
            $fp = sha1('backfill:cmd:' . $cmd->id);
            $logger->record(
                $device,
                'admin',
                'COMMAND_SENT',
                "Perintah Remote: {$cmd->command_type}",
                "Status: {$cmd->status} (Oleh: {$actor})",
                $cmd->status === 'FAILED' ? 'danger' : 'info',
                ['command_type' => $cmd->command_type, 'status' => $cmd->status, 'actor' => $actor],
                $cmd->created_at,
                $fp
            );
        }

        $count++;
    }

    $this->info("Backfill complete for {$count} devices. Total logs: " . DeviceActivityLog::count());
})->purpose('Backfill device activity logs from existing AMAPI telemetry and command history');

// Automatically sync AMAPI fleet every 15 minutes
Schedule::command('mdm:sync-devices')->everyFifteenMinutes();

// Prune old device activity logs daily at 03:30 WIB
Schedule::command('mdm:prune-activity-logs')->dailyAt('03:30');
