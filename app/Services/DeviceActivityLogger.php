<?php

namespace App\Services;

use App\Models\Device;
use App\Models\DeviceActivityLog;
use App\Models\DeviceCommand;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class DeviceActivityLogger
{
    /**
     * Safely record a device activity log with optional deduplication fingerprint.
     */
    public function record(
        Device $device,
        string $category,
        string $eventType,
        string $title,
        ?string $description = null,
        string $severity = 'info',
        array $metadata = [],
        ?Carbon $occurredAt = null,
        ?string $fingerprint = null
    ): ?DeviceActivityLog {
        try {
            $timestamp = ($occurredAt ?? now())->copy()->timezone(config('app.timezone', 'Asia/Jakarta'));

            if ($fingerprint) {
                $exists = DeviceActivityLog::where('device_id', $device->device_id)
                    ->where('event_fingerprint', $fingerprint)
                    ->exists();
                if ($exists) {
                    return null;
                }
            }

            return DeviceActivityLog::create([
                'device_id'         => $device->device_id,
                'branch_id'         => $device->branch_id,
                'category'          => $category,
                'event_type'        => $eventType,
                'severity'          => $severity,
                'title'             => mb_substr($title, 0, 180),
                'description'       => $description,
                'metadata'          => !empty($metadata) ? $metadata : null,
                'event_fingerprint' => $fingerprint,
                'occurred_at'       => $timestamp,
            ]);
        } catch (\Throwable $e) {
            Log::warning('DeviceActivityLogger failed: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Record meaningful events from incoming MDM Location Agent telemetry.
     */
    public function logFromTelemetry(
        Device $device,
        array $validated,
        array $previousTelemetrySims,
        ?float $prevLat,
        ?float $prevLng,
        ?string $prevAppPackage,
        ?array $prevNetworkStatus = null,
        ?array $currentNetworkStatus = null
    ): int {
        $now = now();
        $offlineEventsProcessed = 0;

        // 1. SIM Card anomaly detection (normalized phone numbers)
        $incomingSims = $this->normalizePhoneList($validated['phone_numbers'] ?? []);
        if (!empty($previousTelemetrySims) && empty($incomingSims)) {
            $recentSimAlert = DeviceActivityLog::where('device_id', $device->device_id)
                ->where('event_type', 'SIM_REMOVED')
                ->where('occurred_at', '>=', $now->copy()->subHours(2))
                ->exists();

            if (!$recentSimAlert) {
                $this->record(
                    $device,
                    'sim',
                    'SIM_REMOVED',
                    'Kartu SIM Terdeteksi Dicabut / Hilang',
                    'Sebelumnya terdeteksi nomor: ' . implode(', ', $previousTelemetrySims) . '. Saat ini tidak ada nomor SIM terbaca dari perangkat.',
                    'danger',
                    ['previous_sims' => $previousTelemetrySims, 'current_sims' => []],
                    $now
                );
            }
        } elseif (empty($previousTelemetrySims) && !empty($incomingSims)) {
            // Only log SIM_INSERTED if the device has previously reported at least once
            if ($device->location_updated_at !== null) {
                $recentInsert = DeviceActivityLog::where('device_id', $device->device_id)
                    ->where('event_type', 'SIM_INSERTED')
                    ->where('occurred_at', '>=', $now->copy()->subHours(2))
                    ->exists();

                if (!$recentInsert) {
                    $this->record(
                        $device,
                        'sim',
                        'SIM_INSERTED',
                        'Kartu SIM Terdeteksi Terpasang',
                        'Nomor terdeteksi: ' . implode(', ', $incomingSims),
                        'success',
                        ['current_sims' => $incomingSims],
                        $now
                    );
                }
            }
        } elseif (!empty($previousTelemetrySims) && !empty($incomingSims) && $previousTelemetrySims !== $incomingSims) {
            $this->record(
                $device,
                'sim',
                'SIM_CHANGED',
                'Kartu SIM Terdeteksi Berganti',
                'Sebelumnya: ' . implode(', ', $previousTelemetrySims) . ' → Sekarang: ' . implode(', ', $incomingSims),
                'warning',
                ['previous_sims' => $previousTelemetrySims, 'current_sims' => $incomingSims],
                $now
            );
        }

        // 2. Low battery warning (<= 20%, throttled per 3 hours)
        $battery = isset($validated['battery_level']) ? (float) $validated['battery_level'] : null;
        if ($battery !== null && $battery <= 20) {
            $recentLowBatt = DeviceActivityLog::where('device_id', $device->device_id)
                ->where('event_type', 'BATTERY_LOW')
                ->where('occurred_at', '>=', $now->copy()->subHours(3))
                ->exists();

            if (!$recentLowBatt) {
                $battInt = (int) round($battery);
                $this->record(
                    $device,
                    'power',
                    'BATTERY_LOW',
                    "Baterai Rendah ({$battInt}%)",
                    $battInt <= 10
                        ? "Baterai perangkat kritis ({$battInt}%), berisiko segera mati/offline."
                        : "Baterai perangkat tersisa {$battInt}%.",
                    $battInt <= 10 ? 'danger' : 'warning',
                    ['battery_level' => $battInt],
                    $now
                );
            }
        }

        // 3. Smart Location & Online Check-in (moved >= 150m OR >= 30 mins since last location log)
        $lat = (float) $validated['latitude'];
        $lng = (float) $validated['longitude'];
        $accuracy = isset($validated['accuracy']) ? round((float) $validated['accuracy'], 1) : null;

        $lastLocLog = DeviceActivityLog::where('device_id', $device->device_id)
            ->where('event_type', 'LOCATION_UPDATE')
            ->latest('occurred_at')
            ->first();

        $shouldLogLocation = false;
        $movedMeters = null;

        if (!$lastLocLog) {
            $shouldLogLocation = true;
        } else {
            $refLat = $lastLocLog->metadata['latitude'] ?? $prevLat;
            $refLng = $lastLocLog->metadata['longitude'] ?? $prevLng;
            if ($refLat !== null && $refLng !== null) {
                $movedMeters = $this->haversineMeters((float) $refLat, (float) $refLng, $lat, $lng);
            }
            $minsSince = $lastLocLog->occurred_at ? $lastLocLog->occurred_at->diffInMinutes($now) : 999;

            if (($movedMeters !== null && $movedMeters >= 150) || $minsSince >= 30) {
                $shouldLogLocation = true;
            }
        }

        if ($shouldLogLocation) {
            $isMoved = $movedMeters !== null && $movedMeters >= 150;
            $title = $isMoved
                ? 'Perangkat Berpindah Lokasi (' . ($movedMeters >= 1000 ? round($movedMeters / 1000, 1) . ' km' : round($movedMeters) . ' m') . ')'
                : 'Check-In Online & Lokasi GPS';

            $descParts = [sprintf('Koordinat %.5f, %.5f', $lat, $lng)];
            if ($accuracy !== null) {
                $descParts[] = "Akurasi ±{$accuracy} m";
            }
            if ($battery !== null) {
                $descParts[] = 'Baterai ' . (int) round($battery) . '%';
            }

            $this->record(
                $device,
                'location',
                'LOCATION_UPDATE',
                $title,
                implode(' • ', $descParts),
                'info',
                [
                    'latitude'      => $lat,
                    'longitude'     => $lng,
                    'accuracy'      => $accuracy,
                    'battery_level' => $battery !== null ? (int) round($battery) : null,
                    'moved_meters'  => $movedMeters !== null ? (int) round($movedMeters) : null,
                ],
                $now
            );
        }

        // 4. Foreground App usage change
        $appPkg = !empty($validated['last_app_package']) ? trim($validated['last_app_package']) : null;
        if ($appPkg) {
            $appName = !empty($validated['last_app_name']) ? trim($validated['last_app_name']) : $appPkg;
            $recentSameApp = DeviceActivityLog::where('device_id', $device->device_id)
                ->where('event_type', 'APP_USED')
                ->where('occurred_at', '>=', $now->copy()->subMinutes(30))
                ->latest('occurred_at')
                ->first();

            if (!$recentSameApp || ($recentSameApp->metadata['package_name'] ?? null) !== $appPkg) {
                $this->record(
                    $device,
                    'app',
                    'APP_USED',
                    "Membuka Aplikasi: {$appName}",
                    "Package: {$appPkg}",
                    'info',
                    ['package_name' => $appPkg, 'app_name' => $appName],
                    $now
                );
            }
        }

        // 5. Network & Connectivity status transitions (Wi-Fi, Mobile Data, Airplane Mode, Active Network)
        if ($currentNetworkStatus !== null) {
            $this->logNetworkTransitions($device, $prevNetworkStatus, $currentNetworkStatus, $now);
        }

        // 6. Ingest buffered offline events captured locally by the agent while device had no internet
        if (!empty($validated['offline_events']) && is_array($validated['offline_events'])) {
            $offlineEventsProcessed = $this->logOfflineBufferedEvents($device, $validated['offline_events']);
        }

        return $offlineEventsProcessed;
    }

    /**
     * Record significant transitions in Wi-Fi, Mobile Data, Airplane Mode, or active connection type.
     */
    protected function logNetworkTransitions(
        Device $device,
        ?array $prev,
        array $curr,
        Carbon $now
    ): void {
        // Airplane mode turned ON
        if (($curr['airplane_mode'] ?? null) === true && ($prev['airplane_mode'] ?? null) !== true) {
            $this->record(
                $device,
                'sim',
                'AIRPLANE_MODE_ON',
                'Mode Pesawat Terdeteksi Aktif',
                'Perangkat melaporkan Mode Pesawat dalam kondisi aktif.',
                'danger',
                $curr,
                $now
            );
        }

        if ($prev === null) {
            return;
        }

        // Mobile data turned OFF / ON
        $prevMobile = $prev['mobile_data_enabled'] ?? null;
        $currMobile = $curr['mobile_data_enabled'] ?? null;
        if ($prevMobile !== null && $currMobile !== null && $prevMobile !== $currMobile) {
            if ($currMobile === false) {
                $this->record(
                    $device,
                    'sim',
                    'MOBILE_DATA_DISABLED',
                    'Data Seluler Dimatikan',
                    'Toggle data seluler berubah dari AKTIF menjadi NONAKTIF.',
                    'warning',
                    ['previous' => $prev, 'current' => $curr],
                    $now
                );
            } else {
                $this->record(
                    $device,
                    'sim',
                    'MOBILE_DATA_ENABLED',
                    'Data Seluler Diaktifkan Kembali',
                    'Toggle data seluler kembali dalam kondisi AKTIF.',
                    'success',
                    ['previous' => $prev, 'current' => $curr],
                    $now
                );
            }
        }

        // Wi-Fi turned ON / OFF
        $prevWifi = $prev['wifi_enabled'] ?? null;
        $currWifi = $curr['wifi_enabled'] ?? null;
        if ($prevWifi !== null && $currWifi !== null && $prevWifi !== $currWifi) {
            $ssidInfo = !empty($curr['wifi_ssid']) ? " (SSID: {$curr['wifi_ssid']})" : '';
            $this->record(
                $device,
                'sim',
                $currWifi ? 'WIFI_ENABLED' : 'WIFI_DISABLED',
                $currWifi ? 'Wi-Fi Diaktifkan' : 'Wi-Fi Dimatikan',
                $currWifi
                    ? "Status Wi-Fi perangkat berubah menjadi ON{$ssidInfo}."
                    : 'Status Wi-Fi perangkat berubah menjadi OFF.',
                'info',
                ['previous' => $prev, 'current' => $curr],
                $now
            );
        }

        // Active transport switched (e.g. CELLULAR -> WIFI or WIFI -> CELLULAR), throttled 15m
        $prevType = $prev['active_network_type'] ?? null;
        $currType = $curr['active_network_type'] ?? null;
        if (
            $prevType && $currType && $prevType !== $currType
            && in_array($prevType, ['WIFI', 'CELLULAR'], true)
            && in_array($currType, ['WIFI', 'CELLULAR'], true)
        ) {
            $recentSwitch = DeviceActivityLog::where('device_id', $device->device_id)
                ->where('event_type', 'NETWORK_CHANGED')
                ->where('occurred_at', '>=', $now->copy()->subMinutes(15))
                ->exists();

            if (!$recentSwitch) {
                $targetDetail = $currType === 'WIFI'
                    ? 'Wi-Fi' . (!empty($curr['wifi_ssid']) ? " ({$curr['wifi_ssid']})" : '')
                    : 'Data Seluler' . (!empty($curr['cellular_network_type']) ? " ({$curr['cellular_network_type']})" : '');

                $this->record(
                    $device,
                    'sim',
                    'NETWORK_CHANGED',
                    "Koneksi Beralih ke {$targetDetail}",
                    "Jalur internet perangkat berpindah dari {$prevType} ke {$targetDetail}.",
                    'info',
                    ['from' => $prevType, 'to' => $currType, 'wifi_ssid' => $curr['wifi_ssid'] ?? null, 'cellular_network_type' => $curr['cellular_network_type'] ?? null],
                    $now
                );
            }
        }
    }

    /**
     * Ingest offline events buffered locally on the device while disconnected from the internet.
     */
    protected function logOfflineBufferedEvents(Device $device, array $events): int
    {
        $processed = 0;

        foreach ($events as $ev) {
            $rawType = strtoupper(trim((string) ($ev['event_type'] ?? '')));
            $rawTime = trim((string) ($ev['occurred_at'] ?? ''));
            if ($rawType === '' || $rawTime === '') {
                continue;
            }

            try {
                $occurredAt = Carbon::parse($rawTime)->timezone(config('app.timezone', 'Asia/Jakarta'));
            } catch (\Throwable $e) {
                continue;
            }

            // Ignore invalid timestamps far in the future or older than 60 days
            if ($occurredAt->gt(now()->addMinutes(10)) || $occurredAt->lt(now()->subDays(60))) {
                continue;
            }

            $details = !empty($ev['details']) ? trim((string) $ev['details']) : null;
            $meta = is_array($ev['metadata'] ?? null) ? $ev['metadata'] : [];
            $meta['source'] = 'agent_offline_buffer';

            $mapped = match ($rawType) {
                'INTERNET_LOST'        => ['sim', 'INTERNET_LOST', 'warning', 'Koneksi Internet Terputus (Log Offline)', $details ?? 'Perangkat kehilangan akses internet saat di lapangan.'],
                'INTERNET_RESTORED'    => ['sim', 'INTERNET_RESTORED', 'success', 'Koneksi Internet Pulih (Log Offline)', $details ?? 'Perangkat kembali mendapatkan koneksi internet.'],
                'WIFI_DISABLED'        => ['sim', 'WIFI_DISABLED', 'info', 'Wi-Fi Dimatikan (Log Offline)', $details ?? 'Toggle Wi-Fi dimatikan saat perangkat offline.'],
                'WIFI_ENABLED'         => ['sim', 'WIFI_ENABLED', 'info', 'Wi-Fi Diaktifkan (Log Offline)', $details ?? 'Toggle Wi-Fi diaktifkan saat perangkat offline.'],
                'MOBILE_DATA_DISABLED' => ['sim', 'MOBILE_DATA_DISABLED', 'warning', 'Data Seluler Dimatikan (Log Offline)', $details ?? 'Data seluler dinonaktifkan saat perangkat offline.'],
                'MOBILE_DATA_ENABLED'  => ['sim', 'MOBILE_DATA_ENABLED', 'success', 'Data Seluler Diaktifkan (Log Offline)', $details ?? 'Data seluler diaktifkan kembali.'],
                'AIRPLANE_MODE_ON'     => ['sim', 'AIRPLANE_MODE_ON', 'danger', 'Mode Pesawat Diaktifkan (Log Offline)', $details ?? 'Mode pesawat terdeteksi aktif sebelum perangkat offline.'],
                'SIM_REMOVED'          => ['sim', 'SIM_REMOVED', 'danger', 'Kartu SIM Dicabut (Log Offline)', $details ?? 'Kartu SIM terdeteksi dilepas saat perangkat offline.'],
                'SHUTDOWN'             => ['power', 'SHUTDOWN', 'warning', 'Perangkat Dimatikan (Log Offline)', $details ?? 'Perangkat menerima sinyal shutdown sebelum terputus.'],
                'BOOT_COMPLETED'       => ['power', 'BOOT_COMPLETED', 'info', 'Perangkat Dinyalakan (Log Offline)', $details ?? 'Perangkat selesai booting.'],
                default                => ['sim', $rawType, 'info', "Event Jaringan: {$rawType}", $details ?? 'Dilaporkan dari buffer offline aplikasi agen.'],
            };

            $fingerprint = 'offline_' . strtolower($mapped[1]) . '_' . $occurredAt->copy()->utc()->format('YmdHis');

            $created = $this->record(
                $device,
                $mapped[0],
                $mapped[1],
                $mapped[3],
                $mapped[4],
                $mapped[2],
                $meta,
                $occurredAt,
                $fingerprint
            );

            if ($created) {
                $processed++;
            }
        }

        return $processed;
    }

    /**
     * Import deduplicated Google AMAPI powerManagementEvents and detect SIM / Policy changes.
     */
    public function logFromAmapiSync(
        Device $device,
        array $rawDeviceData,
        ?string $oldPolicyId = null,
        array $oldAmapiIccIds = []
    ): void {
        // 1. Import power management events (sorted chronologically so SHUTDOWN -> BOOT_COMPLETED can be correlated)
        $events = $rawDeviceData['powerManagementEvents'] ?? [];
        if (is_array($events) && !empty($events)) {
            usort($events, fn ($a, $b) => strcmp((string)($a['createTime'] ?? ''), (string)($b['createTime'] ?? '')));

            $batchShutdownTimes = [];
            $batchBootTimes = [];

            foreach ($events as $ev) {
                $type = $ev['eventType'] ?? null;
                $createTime = $ev['createTime'] ?? null;
                if (!$type || !$createTime) {
                    continue;
                }

                try {
                    $occurredAt = Carbon::parse($createTime)->timezone(config('app.timezone', 'Asia/Jakarta'));
                } catch (\Throwable $e) {
                    continue;
                }

                // Only import events from the last 30 days
                if ($occurredAt->lt(now()->subDays(30))) {
                    continue;
                }

                if ($type === 'SHUTDOWN') {
                    $batchShutdownTimes[] = $occurredAt;
                }

                // Skip normal high battery snapshots to avoid spam; only keep low battery <= 20%
                $battery = isset($ev['batteryLevel']) ? (float) $ev['batteryLevel'] : null;
                if ($type === 'BATTERY_LEVEL_COLLECTED') {
                    if ($battery === null || $battery > 20) {
                        continue;
                    }
                    $mappedType = 'BATTERY_LOW';
                } else {
                    $mappedType = $type;
                }

                // Special heuristic for BOOT_COMPLETED: detect Force Reboot / repeated boot (indication of Recovery Mode attempt)
                if ($mappedType === 'BOOT_COMPLETED') {
                    $batchBootTimes[] = $occurredAt;

                    // Check if preceded by a clean SHUTDOWN within 20 mins (in this batch or already in DB)
                    $hasCleanShutdown = false;
                    foreach ($batchShutdownTimes as $sdTime) {
                        $diffMin = $sdTime->diffInMinutes($occurredAt, false);
                        if ($diffMin >= 0 && $diffMin <= 20) {
                            $hasCleanShutdown = true;
                            break;
                        }
                    }
                    if (!$hasCleanShutdown) {
                        $hasCleanShutdown = DeviceActivityLog::where('device_id', $device->device_id)
                            ->where('event_type', 'SHUTDOWN')
                            ->whereBetween('occurred_at', [$occurredAt->copy()->subMinutes(20), $occurredAt])
                            ->exists();
                    }

                    // Check if admin issued remote REBOOT within 15 mins
                    $isAdminReboot = DeviceCommand::where('device_id', $device->device_id)
                        ->where('command_type', 'REBOOT')
                        ->whereBetween('created_at', [$occurredAt->copy()->subMinutes(15), $occurredAt->copy()->addMinutes(2)])
                        ->exists();

                    // Count boots in the past 60 mins
                    $recentBootsInBatch = count(array_filter($batchBootTimes, function (Carbon $bt) use ($occurredAt) {
                        $d = $bt->diffInMinutes($occurredAt, false);
                        return $d >= 0 && $d <= 60;
                    }));
                    $recentBootsInDb = DeviceActivityLog::where('device_id', $device->device_id)
                        ->whereIn('event_type', ['BOOT_COMPLETED', 'FORCE_REBOOT_SUSPECTED'])
                        ->whereBetween('occurred_at', [$occurredAt->copy()->subMinutes(60), $occurredAt->copy()->subSecond()])
                        ->count();
                    $totalBoots1h = max($recentBootsInBatch, $recentBootsInDb + 1);

                    // Also record standard BOOT_COMPLETED (if not already recorded)
                    $bootFp = sha1("amapi:BOOT_COMPLETED:{$createTime}");
                    $this->record(
                        $device,
                        'power',
                        'BOOT_COMPLETED',
                        'Perangkat Dinyalakan / Restart',
                        $isAdminReboot
                            ? 'Perangkat selesai restart setelah perintah REBOOT dari admin.'
                            : 'Perangkat selesai melakukan proses booting (restart/nyala).',
                        'warning',
                        ['source' => 'google_amapi', 'raw_event_type' => $type, 'clean_shutdown' => $hasCleanShutdown],
                        $occurredAt,
                        $bootFp
                    );

                    // Fire Security Alert if rapid repeated reboot (>=2x in 1h) OR unclean boot (no prior SHUTDOWN and not admin REBOOT)
                    if (!$isAdminReboot && ($totalBoots1h >= 2 || !$hasCleanShutdown)) {
                        $secFp = sha1("amapi:FORCE_REBOOT_SUSPECTED:{$createTime}");
                        $secTitle = $totalBoots1h >= 2
                            ? "Restart Berulang ({$totalBoots1h}x/Jam) — Indikasi Percobaan Recovery Mode"
                            : 'Restart Paksa — Indikasi Tombol Power / Recovery Mode';
                        $secDesc = $totalBoots1h >= 2
                            ? "Terdeteksi {$totalBoots1h} kali perangkat boot ulang dalam 1 jam terakhir tanpa perintah admin. Perlu diwaspadai adanya percobaan masuk Recovery Mode / hard-reset."
                            : 'Perangkat menyala kembali tanpa catatan shutdown normal sebelumnya. Bisa disebabkan tombol Power ditahan paksa (percobaan Recovery Mode) atau baterai sempat habis mendadak.';

                        $this->record(
                            $device,
                            'security',
                            'FORCE_REBOOT_SUSPECTED',
                            $secTitle,
                            $secDesc,
                            'danger',
                            [
                                'source'         => 'google_amapi',
                                'boots_in_1h'    => $totalBoots1h,
                                'clean_shutdown' => $hasCleanShutdown,
                            ],
                            $occurredAt,
                            $secFp
                        );
                    }
                    continue;
                }

                $supported = [
                    'SHUTDOWN'           => ['Perangkat Dimatikan', 'Perangkat melakukan shutdown (mati daya).', 'danger'],
                    'BATTERY_LOW'        => ['Baterai Rendah' . ($battery !== null ? ' (' . (int) round($battery) . '%)' : ''), 'Sistem Android melaporkan kapasitas baterai rendah.', ($battery !== null && $battery <= 10) ? 'danger' : 'warning'],
                    'POWER_CONNECTED'    => ['Charger Terhubung', 'Perangkat mulai mengisi daya baterai.', 'info'],
                    'POWER_DISCONNECTED' => ['Charger Dilepas', 'Perangkat berhenti mengisi daya baterai.', 'info'],
                ];

                if (!isset($supported[$mappedType])) {
                    continue;
                }

                [$title, $desc, $severity] = $supported[$mappedType];
                $fp = sha1("amapi:{$mappedType}:{$createTime}");
                $meta = ['source' => 'google_amapi', 'raw_event_type' => $type];
                if ($battery !== null) {
                    $meta['battery_level'] = (int) round($battery);
                }

                $this->record($device, 'power', $mappedType, $title, $desc, $severity, $meta, $occurredAt, $fp);
            }
        }

        // 2. Detect AMAPI ICCID (SIM card hardware) changes
        $newIccIds = $this->extractAmapiIccIds($rawDeviceData);
        if (!empty($oldAmapiIccIds) && empty($newIccIds)) {
            $this->record(
                $device,
                'sim',
                'SIM_REMOVED',
                'Kartu SIM Tidak Terdeteksi (AMAPI)',
                'Sebelumnya terdeteksi ICCID: ' . implode(', ', $oldAmapiIccIds) . '. Saat sinkronisasi AMAPI terbaru, tidak ada SIM aktif.',
                'danger',
                ['previous_iccids' => $oldAmapiIccIds, 'current_iccids' => [], 'source' => 'google_amapi'],
                now(),
                sha1('amapi:sim_removed:' . now()->format('Y-m-d-H'))
            );
        } elseif (!empty($oldAmapiIccIds) && !empty($newIccIds) && $oldAmapiIccIds !== $newIccIds) {
            $this->record(
                $device,
                'sim',
                'SIM_CHANGED',
                'Kartu SIM Berganti (AMAPI)',
                'ICCID berubah dari ' . implode(', ', $oldAmapiIccIds) . ' menjadi ' . implode(', ', $newIccIds),
                'warning',
                ['previous_iccids' => $oldAmapiIccIds, 'current_iccids' => $newIccIds, 'source' => 'google_amapi'],
                now(),
                sha1('amapi:sim_changed:' . implode(',', $newIccIds) . ':' . now()->format('Y-m-d'))
            );
        }

        // 3. Policy change detected during sync
        if ($oldPolicyId && $device->policy_id && $oldPolicyId !== $device->policy_id) {
            $this->record(
                $device,
                'admin',
                'POLICY_CHANGED',
                "Kebijakan Berubah: {$oldPolicyId} → {$device->policy_id}",
                'Terdeteksi saat sinkronisasi kebijakan perangkat Google AMAPI.',
                $device->policy_id === 'Gagal_bayar' ? 'danger' : 'success',
                ['old_policy' => $oldPolicyId, 'new_policy' => $device->policy_id, 'source' => 'google_amapi'],
                now(),
                sha1("sync:policy:{$oldPolicyId}:{$device->policy_id}:" . now()->format('Y-m-d-H'))
            );
        }
    }

    /**
     * Flag active non-Lunas devices that suddenly went offline >24h while battery was still high (>=30%)
     * without a clean shutdown (possible forced power-off, SIM removal, or stuck on FRP screen after hard-reset).
     */
    public function checkSuddenHighBatteryOffline(): int
    {
        $flagged = 0;
        $offlineDevices = Device::offlineAlert()->get();

        foreach ($offlineDevices as $device) {
            $battery = $device->battery_level;
            if ($battery === null || $battery < 30) {
                continue;
            }

            $lastSeen = $device->effective_last_seen;
            if (!$lastSeen) {
                continue;
            }

            // Skip if already alerted in the last 72 hours
            $recentAlert = DeviceActivityLog::where('device_id', $device->device_id)
                ->where('event_type', 'SUDDEN_OFFLINE_HIGH_BATTERY')
                ->where('occurred_at', '>=', now()->subHours(72))
                ->exists();
            if ($recentAlert) {
                continue;
            }

            // Skip if there was a normal SHUTDOWN within 30 mins of lastSeen
            $hadCleanShutdown = DeviceActivityLog::where('device_id', $device->device_id)
                ->where('event_type', 'SHUTDOWN')
                ->whereBetween('occurred_at', [$lastSeen->copy()->subMinutes(30), $lastSeen->copy()->addMinutes(30)])
                ->exists();
            if ($hadCleanShutdown) {
                continue;
            }

            $hours = $device->offline_duration_hours;
            $this->record(
                $device,
                'security',
                'SUDDEN_OFFLINE_HIGH_BATTERY',
                "Offline Mendadak Saat Baterai Tinggi ({$battery}%)",
                "Perangkat tidak melapor selama ~{$hours} jam padahal baterai terakhir masih {$battery}% tanpa shutdown normal. Indikasi dimatikan paksa, SIM dicabut/paket data habis, atau terkunci layar FRP setelah percobaan hard-reset.",
                'danger',
                ['last_battery' => $battery, 'offline_hours' => $hours, 'last_seen' => $lastSeen->toIso8601String()],
                now()
            );
            $flagged++;
        }

        return $flagged;
    }

    /**
     * Log explicit admin action (command, policy switch, lock/unlock, lunas).
     */
    public function logAdminAction(
        Device $device,
        string $eventType,
        string $title,
        ?string $description = null,
        string $severity = 'info',
        array $metadata = []
    ): ?DeviceActivityLog {
        $actor = auth()->user()?->name ?? auth()->user()?->username ?? 'System';
        $meta = array_merge(['actor' => $actor], $metadata);
        $fullDesc = trim(($description ? $description . ' ' : '') . "(Oleh: {$actor})");

        return $this->record($device, 'admin', $eventType, $title, $fullDesc, $severity, $meta, now());
    }

    public function normalizePhoneList(array $phones): array
    {
        $normalized = [];
        foreach ($phones as $p) {
            if (!is_string($p) || trim($p) === '') {
                continue;
            }
            $fmt = Device::formatLocalPhone($p);
            if ($fmt) {
                $normalized[] = $fmt;
            }
        }
        $normalized = array_values(array_unique($normalized));
        sort($normalized);
        return $normalized;
    }

    public function extractAmapiIccIds(array $rawDeviceData): array
    {
        $telephony = $rawDeviceData['networkInfo']['telephonyInfos'] ?? [];
        $ids = [];
        if (is_array($telephony)) {
            foreach ($telephony as $sim) {
                if (!empty($sim['iccId'])) {
                    $ids[] = trim((string) $sim['iccId']);
                }
            }
        }
        $ids = array_values(array_unique($ids));
        sort($ids);
        return $ids;
    }

    protected function haversineMeters(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
            * sin($dLon / 2) * sin($dLon / 2);
        return $earthRadius * (2 * atan2(sqrt($a), sqrt(1 - $a)));
    }
}
