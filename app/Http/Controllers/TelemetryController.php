<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Device;
use App\Services\DeviceActivityLogger;

class TelemetryController extends Controller
{
    private const AGENT_TOKENS = [
        'kitapantau_mdm_loc_2026_secret',
        'amanin_mdm_loc_2026_secret',
    ];

    /**
     * Receive real-time GPS coordinates from the KitaPantau Location Agent APK.
     * Endpoint: POST /api/telemetry/location
     */
    public function reportLocation(Request $request)
    {
        $token = $request->header('X-MDM-Token') ?? $request->input('token');
        if (!in_array($token, self::AGENT_TOKENS, true)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized telemetry token.',
            ], 401);
        }

        \Illuminate\Support\Facades\Log::info('TELEMETRY_PAYLOAD: ' . json_encode($request->all()));

        $validated = $request->validate([
            'latitude'                    => ['required', 'numeric', 'between:-90,90'],
            'longitude'                   => ['required', 'numeric', 'between:-180,180'],
            'accuracy'                    => ['nullable', 'numeric', 'min:0'],
            'android_id'                  => ['nullable', 'string', 'max:100'],
            'device_code'                 => ['nullable', 'string', 'max:150'],
            'phone_numbers'               => ['nullable', 'array'],
            'hardware_model'              => ['nullable', 'string', 'max:150'],
            'brand'                       => ['nullable', 'string', 'max:100'],
            'battery_level'               => ['nullable', 'numeric', 'between:0,100'],
            'last_app_package'            => ['nullable', 'string', 'max:150'],
            'last_app_name'               => ['nullable', 'string', 'max:150'],
            'last_app_time'               => ['nullable', 'string', 'max:100'],
            // Network & connectivity telemetry (optional, backward-compatible with older APK versions)
            'internet_available'          => ['nullable', 'boolean'],
            'active_network_type'         => ['nullable', 'string', 'max:30'],
            'wifi_enabled'                => ['nullable', 'boolean'],
            'wifi_connected'              => ['nullable', 'boolean'],
            'wifi_ssid'                   => ['nullable', 'string', 'max:100'],
            'wifi_rssi'                   => ['nullable', 'integer', 'between:-127,0'],
            'mobile_data_enabled'         => ['nullable', 'boolean'],
            'cellular_network_type'       => ['nullable', 'string', 'max:30'],
            'cellular_signal_level'       => ['nullable', 'integer', 'between:0,4'],
            'airplane_mode'               => ['nullable', 'boolean'],
            // Buffered offline events collected locally while device had no internet
            'offline_events'              => ['nullable', 'array', 'max:50'],
            'offline_events.*.event_type' => ['required_with:offline_events', 'string', 'max:60'],
            'offline_events.*.occurred_at'=> ['required_with:offline_events', 'string', 'max:60'],
            'offline_events.*.details'    => ['nullable', 'string', 'max:255'],
            'offline_events.*.metadata'   => ['nullable', 'array'],
        ]);

        $lat = (float) $validated['latitude'];
        $lng = (float) $validated['longitude'];

        // Ignore only Google Play automated pre-launch crawler bot (Mountain View, CA: ~37.42, -122.08)
        if (abs($lat - 37.42) < 0.2 && abs($lng - (-122.08)) < 0.2) {
            return response()->json([
                'success' => false,
                'matched' => false,
                'message' => 'Koordinat automated Google Play test lab diabaikan.',
            ], 422);
        }

        $androidId     = !empty($validated['android_id']) ? trim($validated['android_id']) : null;
        $deviceCode    = !empty($validated['device_code']) ? trim($validated['device_code']) : null;
        $phoneNumbers  = $validated['phone_numbers'] ?? [];
        $hardwareModel = !empty($validated['hardware_model']) ? trim($validated['hardware_model']) : null;
        $batteryLevel  = isset($validated['battery_level']) ? (float) $validated['battery_level'] : null;

        $device = $this->resolveDevice($androidId, $deviceCode, $phoneNumbers, $hardwareModel, $batteryLevel);

        if (!$device) {
            return response()->json([
                'success'    => false,
                'matched'    => false,
                'needs_code' => true,
                'message'    => 'Perangkat belum teridentifikasi otomatis. Masukkan ID Pengguna, No. IMEI, atau Kode Perangkat (1x saja).',
            ], 404);
        }

        $updateData = [
            'latitude'            => (float) $validated['latitude'],
            'longitude'           => (float) $validated['longitude'],
            'location_accuracy'   => isset($validated['accuracy']) ? (float) $validated['accuracy'] : null,
            'location_updated_at' => now(),
            'last_status_report'  => now(),
        ];

        if ($androidId) {
            Device::where('agent_android_id', $androidId)
                ->where('id', '!=', $device->id)
                ->update(['agent_android_id' => null]);

            if ($device->agent_android_id !== $androidId) {
                $updateData['agent_android_id'] = $androidId;
            }
        }

        // Capture previous state before updating for activity diffing
        $activityLogger = app(DeviceActivityLogger::class);
        $raw = $device->raw_device_data ?? [];
        $previousTelemetrySims = isset($raw['lastTelemetrySims']) && is_array($raw['lastTelemetrySims'])
            ? $raw['lastTelemetrySims']
            : $activityLogger->normalizePhoneList($device->detected_phone_numbers);
        $prevLat = $device->latitude;
        $prevLng = $device->longitude;
        $prevAppPackage = $raw['lastAppUsage']['package_name'] ?? null;
        $prevNetworkStatus = is_array($raw['networkStatus'] ?? null) ? $raw['networkStatus'] : null;

        // Normalize incoming network & connectivity telemetry if provided
        $networkPayloadKeys = [
            'internet_available',
            'active_network_type',
            'wifi_enabled',
            'wifi_connected',
            'wifi_ssid',
            'wifi_rssi',
            'mobile_data_enabled',
            'cellular_network_type',
            'cellular_signal_level',
            'airplane_mode',
        ];
        $hasNetworkTelemetry = false;
        foreach ($networkPayloadKeys as $netKey) {
            if (array_key_exists($netKey, $validated) && $validated[$netKey] !== null) {
                $hasNetworkTelemetry = true;
                break;
            }
        }

        $normalizedNetwork = null;
        if ($hasNetworkTelemetry) {
            $rawSsid = isset($validated['wifi_ssid']) ? trim($validated['wifi_ssid'], " \t\n\r\0\x0B\"") : null;
            if ($rawSsid === '' || strcasecmp((string) $rawSsid, '<unknown ssid>') === 0) {
                $rawSsid = null;
            }

            $activeType = !empty($validated['active_network_type'])
                ? strtoupper(trim($validated['active_network_type']))
                : null;
            if (!$activeType) {
                if (!empty($validated['wifi_connected'])) {
                    $activeType = 'WIFI';
                } elseif (!empty($validated['mobile_data_enabled'])) {
                    $activeType = 'CELLULAR';
                } elseif (array_key_exists('internet_available', $validated) && $validated['internet_available'] === false) {
                    $activeType = 'NONE';
                } else {
                    $activeType = 'UNKNOWN';
                }
            }

            $normalizedNetwork = [
                'internet_available'    => array_key_exists('internet_available', $validated) && $validated['internet_available'] !== null
                    ? (bool) $validated['internet_available']
                    : true,
                'active_network_type'   => $activeType,
                'wifi_enabled'          => array_key_exists('wifi_enabled', $validated) && $validated['wifi_enabled'] !== null
                    ? (bool) $validated['wifi_enabled']
                    : null,
                'wifi_connected'        => array_key_exists('wifi_connected', $validated) && $validated['wifi_connected'] !== null
                    ? (bool) $validated['wifi_connected']
                    : ($activeType === 'WIFI' ? true : null),
                'wifi_ssid'             => $rawSsid,
                'wifi_rssi'             => isset($validated['wifi_rssi']) ? (int) $validated['wifi_rssi'] : null,
                'mobile_data_enabled'   => array_key_exists('mobile_data_enabled', $validated) && $validated['mobile_data_enabled'] !== null
                    ? (bool) $validated['mobile_data_enabled']
                    : null,
                'cellular_network_type' => !empty($validated['cellular_network_type']) ? strtoupper(trim($validated['cellular_network_type'])) : null,
                'cellular_signal_level' => isset($validated['cellular_signal_level']) ? (int) $validated['cellular_signal_level'] : null,
                'airplane_mode'         => array_key_exists('airplane_mode', $validated) && $validated['airplane_mode'] !== null
                    ? (bool) $validated['airplane_mode']
                    : null,
                'updated_at'            => now()->toIso8601ZuluString(),
            ];
        }

        // Record structured device activities (SIM removal/change, network changes, low battery, location, app, offline events)
        $offlineEventsProcessed = $activityLogger->logFromTelemetry(
            $device,
            $validated,
            $previousTelemetrySims,
            $prevLat,
            $prevLng,
            $prevAppPackage,
            $prevNetworkStatus,
            $normalizedNetwork
        );

        // Update telemetry data in raw_device_data (battery, last used app, networkStatus, & last telemetry SIMs)
        $rawUpdated = false;
        $incomingNormalizedSims = $activityLogger->normalizePhoneList($phoneNumbers);
        if (($raw['lastTelemetrySims'] ?? null) !== $incomingNormalizedSims) {
            $raw['lastTelemetrySims'] = $incomingNormalizedSims;
            $rawUpdated = true;
        }

        if ($normalizedNetwork !== null) {
            $raw['networkStatus'] = $normalizedNetwork;
            $rawUpdated = true;
        }

        if (isset($validated['battery_level']) && $validated['battery_level'] !== null) {
            $events = $raw['powerManagementEvents'] ?? [];
            $events[] = [
                'eventType'    => 'BATTERY_LEVEL_COLLECTED',
                'batteryLevel' => (float) $validated['battery_level'],
                'createTime'   => now()->toIso8601ZuluString(),
            ];
            // Keep last 20 events
            $raw['powerManagementEvents'] = array_slice($events, -20);
            $rawUpdated = true;
        }

        if (!empty($validated['last_app_package'])) {
            $raw['lastAppUsage'] = [
                'package_name' => trim($validated['last_app_package']),
                'app_name'     => !empty($validated['last_app_name']) ? trim($validated['last_app_name']) : trim($validated['last_app_package']),
                'last_time'    => !empty($validated['last_app_time']) ? trim($validated['last_app_time']) : now()->timezone('Asia/Jakarta')->format('d M Y, H:i:s') . ' WIB',
                'updated_at'   => now()->toIso8601ZuluString(),
            ];
            $rawUpdated = true;
        }

        if ($rawUpdated) {
            $updateData['raw_device_data'] = $raw;
        }

        $device->update($updateData);
        $device->loadMissing(['owner', 'branch']);

        $isLocked = in_array($device->policy_id, ['Gagal_bayar', 'lock_device'], true);

        return response()->json([
            'success'                 => true,
            'matched'                 => true,
            'device_id'               => $device->short_id,
            'owner_name'              => $device->owner->nama ?? 'Nasabah Terdaftar',
            'member_id'               => $device->owner->id_anggota ?? '-',
            'model'                   => $device->human_model_name,
            'policy_id'               => $device->policy_id ?? 'Mode_kiosk',
            'is_locked'               => $isLocked,
            'branch_name'             => $device->branch?->name ?? 'Cabang Rengasdengklok',
            'branch_phone'            => $device->branch?->contact_phone ?: '0821-1895-4552',
            'branch_address'          => $device->branch?->address ?? 'Rengasdengklok, Karawang',
            'network_status_recorded' => $hasNetworkTelemetry,
            'offline_events_processed'=> $offlineEventsProcessed,
            'updated_at'              => now()->timezone('Asia/Jakarta')->format('d M Y, H:i:s') . ' WIB',
        ]);
    }

    /**
     * Resolve which Device record matches the incoming telemetry payload.
     */
    protected function resolveDevice(
        ?string $androidId,
        ?string $deviceCode,
        array $phoneNumbers,
        ?string $hardwareModel,
        ?float $batteryLevel = null
    ): ?Device {
        // 1. Match by explicit device_code if provided by user/managed config
        if (!empty($deviceCode)) {
            $byCode = Device::with('owner')
                ->where('state', '!=', 'DELETED')
                ->where(function ($q) use ($deviceCode) {
                    $q->where('device_id', $deviceCode)
                      ->orWhere('device_id', 'like', "%/{$deviceCode}")
                      ->orWhere('device_id', 'like', "%{$deviceCode}")
                      ->orWhere('imei', $deviceCode)
                      ->orWhere('serial_number', $deviceCode)
                      ->orWhereHas('owner', function ($oq) use ($deviceCode) {
                          $oq->where('id_anggota', $deviceCode)
                             ->orWhere('telepon', $deviceCode)
                             ->orWhere('nama', $deviceCode);
                      });
                })
                ->first();

            if ($byCode) {
                if (!empty($byCode->hardware_model) && !empty($hardwareModel) && strcasecmp($byCode->hardware_model, $hardwareModel) !== 0) {
                    // Prevent a different phone model (e.g. personal test phone) from overwriting an enrolled device
                    return null;
                }
                return $byCode;
            }
        }

        // 2. Match by previously bound agent_android_id
        if (!empty($androidId)) {
            $byAndroidId = Device::with('owner')
                ->where('state', '!=', 'DELETED')
                ->where('agent_android_id', $androidId)
                ->first();

            if ($byAndroidId) {
                if (empty($byAndroidId->hardware_model) || empty($hardwareModel) || strcasecmp($byAndroidId->hardware_model, $hardwareModel) === 0) {
                    return $byAndroidId;
                }
            }
        }

        // 3. Match by SIM card phone numbers detected on the device
        $normalizedPhones = [];
        foreach ($phoneNumbers as $p) {
            $loc = Device::formatLocalPhone((string) $p);
            if (!empty($loc)) {
                $normalizedPhones[] = $loc;
            }
        }

        if (!empty($normalizedPhones)) {
            $activeDevices = Device::with('owner')->where('state', '!=', 'DELETED')->get();
            foreach ($activeDevices as $dev) {
                if (!empty($dev->hardware_model) && !empty($hardwareModel) && strcasecmp($dev->hardware_model, $hardwareModel) !== 0) {
                    continue;
                }
                $devSimPhones = $dev->detected_phone_numbers;
                $ownerPhone = $dev->owner ? Device::formatLocalPhone($dev->owner->telepon) : null;

                foreach ($normalizedPhones as $np) {
                    if (in_array($np, $devSimPhones, true) || ($ownerPhone && $ownerPhone === $np)) {
                        return $dev;
                    }
                }
            }
        }

        // 4. Match by hardware_model among unbound active devices
        if (!empty($hardwareModel)) {
            $unboundMatches = Device::with('owner')
                ->where('state', '!=', 'DELETED')
                ->where('hardware_model', $hardwareModel)
                ->whereNull('agent_android_id')
                ->orderByDesc('last_status_report')
                ->orderByDesc('updated_at')
                ->get();

            if ($unboundMatches->count() === 1) {
                return $unboundMatches->first();
            }

            if ($unboundMatches->count() > 1) {
                // Prefer device with matching battery level (±3%) if available
                if ($batteryLevel !== null) {
                    foreach ($unboundMatches as $candidate) {
                        if ($candidate->battery_level !== null && abs($candidate->battery_level - $batteryLevel) <= 3) {
                            return $candidate;
                        }
                    }
                }

                // Fallback to the most recently synced unbound device of this hardware model
                return $unboundMatches->first();
            }
        }

        return null;
    }

    /**
     * Download the pre-built KitaPantau Location Agent APK file.
     */
    public function downloadApk()
    {
        $primary = public_path('apk/kitapantau-location-agent.apk');
        $fallback = public_path('apk/amanin-location-agent.apk');
        $path = file_exists($primary) ? $primary : $fallback;
        if (!file_exists($path)) {
            abort(404, 'File APK belum tersedia.');
        }

        return response()->download($path, 'kitapantau-location-agent.apk', [
            'Content-Type' => 'application/vnd.android.package-archive',
        ]);
    }
}
