<?php

namespace App\Services;

use Exception;
use App\Models\Device;
use App\Models\DeviceOwner;
use App\Models\Branch;
use Illuminate\Support\Facades\Log;

class DeviceSyncService
{
    protected AndroidManagementService $amapi;

    public function __construct(AndroidManagementService $amapi)
    {
        $this->amapi = $amapi;
    }

    /**
     * Synchronize all devices from Google AMAPI to the local database.
     */
    public function syncAll(): array
    {
        $syncedCount = 0;
        $errors = [];
        $pageToken = null;
        $seenDeviceIds = [];

        try {
            do {
                $response = $this->amapi->listDevices(100, $pageToken);
                $devices = $response->getDevices() ?? [];

                foreach ($devices as $gDevice) {
                    try {
                        $syncedDev = $this->syncSingleDevice($gDevice);
                        $seenDeviceIds[] = $syncedDev->device_id;
                        $syncedCount++;
                    } catch (Exception $e) {
                        $deviceId = method_exists($gDevice, 'getName') ? $gDevice->getName() : 'Unknown';
                        $errors[] = "Failed syncing {$deviceId}: " . $e->getMessage();
                        Log::warning("DeviceSyncService item error: " . $e->getMessage());
                    }
                }

                $pageToken = method_exists($response, 'getNextPageToken') ? $response->getNextPageToken() : null;
            } while ($pageToken);

            // Reconcile: Mark local ACTIVE devices that no longer exist on Google AMAPI as DELETED
            if (!empty($seenDeviceIds)) {
                $missingDevices = Device::where('state', '!=', 'DELETED')
                    ->whereNotIn('device_id', $seenDeviceIds)
                    ->get();

                $activityLogger = app(DeviceActivityLogger::class);
                foreach ($missingDevices as $missing) {
                    $activityLogger->record(
                        $missing,
                        'security',
                        'DEVICE_WIPED_OR_REMOVED',
                        'Perangkat Hilang / Terhapus dari Google AMAPI',
                        'Perangkat tidak lagi ditemukan pada daftar aktif Google AMAPI saat sinkronisasi. Kemungkinan telah di-unenroll, di-wipe, atau terputus permanen.',
                        'danger',
                        ['source' => 'google_amapi_reconcile'],
                        now()
                    );
                    $missing->update(['state' => 'DELETED']);
                }
            }

            // Detect active devices suddenly offline >24h with high battery (>=30%)
            app(DeviceActivityLogger::class)->checkSuddenHighBatteryOffline();

            // Also sync policies
            $policiesSynced = $this->syncPolicies();

            return [
                'success' => true,
                'synced_count' => $syncedCount,
                'policies_synced' => $policiesSynced,
                'errors' => $errors,
            ];

        } catch (Exception $e) {
            Log::error("DeviceSyncService syncAll fatal error: " . $e->getMessage());
            return [
                'success' => false,
                'synced_count' => $syncedCount,
                'message' => $e->getMessage(),
                'errors' => $errors,
            ];
        }
    }

    /**
     * Parse and upsert a single Google AMAPI device object into the database.
     */
    public function syncSingleDevice($gDevice): Device
    {
        $deviceId = $gDevice->getName();
        $hardwareInfo = method_exists($gDevice, 'getHardwareInfo') ? $gDevice->getHardwareInfo() : null;
        $softwareInfo = method_exists($gDevice, 'getSoftwareInfo') ? $gDevice->getSoftwareInfo() : null;
        $networkInfo = method_exists($gDevice, 'getNetworkInfo') ? $gDevice->getNetworkInfo() : null;
        $memoryInfo = method_exists($gDevice, 'getMemoryInfo') ? $gDevice->getMemoryInfo() : null;

        $model = $hardwareInfo ? $hardwareInfo->getModel() : null;
        $brand = $hardwareInfo ? $hardwareInfo->getBrand() : null;
        $manufacturer = $hardwareInfo ? $hardwareInfo->getManufacturer() : null;
        $serial = $hardwareInfo ? $hardwareInfo->getSerialNumber() : null;
        $androidVersion = $softwareInfo ? $softwareInfo->getAndroidVersion() : null;
        if (empty($androidVersion)) {
            $apiLevel = method_exists($gDevice, 'getApiLevel') ? $gDevice->getApiLevel() : ($gDevice['apiLevel'] ?? null);
            $androidVersion = Device::mapApiLevelToVersion($apiLevel ? (int)$apiLevel : null);
        }

        $policyName = $gDevice->getPolicyName() ?? $gDevice->getAppliedPolicyName() ?? null;
        $policyId = $policyName ? basename($policyName) : null;

        $statusTime = $gDevice->getLastStatusReportTime()
            ? \Carbon\Carbon::parse($gDevice->getLastStatusReportTime())->setTimezone('Asia/Jakarta')
            : null;
        $policySyncTime = (method_exists($gDevice, 'getLastPolicySyncTime') && $gDevice->getLastPolicySyncTime())
            ? \Carbon\Carbon::parse($gDevice->getLastPolicySyncTime())->setTimezone('Asia/Jakarta')
            : null;

        $latestAmapiTime = $statusTime;
        if ($policySyncTime && (!$latestAmapiTime || $policySyncTime->gt($latestAmapiTime))) {
            $latestAmapiTime = $policySyncTime;
        }
        $lastReport = $latestAmapiTime ? $latestAmapiTime->format('Y-m-d H:i:s') : null;
        $enrollmentTime = $gDevice->getEnrollmentTime()
            ? \Carbon\Carbon::parse($gDevice->getEnrollmentTime())->setTimezone('Asia/Jakarta')->format('Y-m-d H:i:s')
            : null;

        $networkInfoArray = $networkInfo ? json_decode(json_encode($networkInfo), true) : null;
        $rawDeviceArray = json_decode(json_encode($gDevice), true);

        $imei = null;
        if (!empty($networkInfoArray['imei'])) {
            $imei = $networkInfoArray['imei'];
        } elseif (!empty($rawDeviceArray['networkInfo']['imei'])) {
            $imei = $rawDeviceArray['networkInfo']['imei'];
        } elseif (!empty($networkInfoArray['telephonyInfos']) && is_array($networkInfoArray['telephonyInfos'])) {
            foreach ($networkInfoArray['telephonyInfos'] as $sim) {
                if (!empty($sim['imei'])) {
                    $imei = $sim['imei'];
                    break;
                }
            }
        }

        $existingDevice = Device::where('device_id', $deviceId)->first();
        $marketingName = $existingDevice?->marketing_name ?: app(DeviceNameService::class)->resolve($brand, $model);

        // Parse AMAPI enrollmentTokenData (contains branch & optional pre-assigned owner metadata)
        $decodedTokenData = null;
        $tokenDataRaw = method_exists($gDevice, 'getEnrollmentTokenData')
            ? $gDevice->getEnrollmentTokenData()
            : ($rawDeviceArray['enrollmentTokenData'] ?? null);

        if (!empty($tokenDataRaw) && is_string($tokenDataRaw)) {
            $parsed = json_decode($tokenDataRaw, true);
            if (is_array($parsed)) {
                $decodedTokenData = $parsed;
            }
        }

        // Resolve branch_id from existing device or AMAPI enrollmentTokenData
        $branchId = $existingDevice?->branch_id;
        $resolvedBranch = null;
        if (!$branchId && is_array($decodedTokenData)) {
            if (!empty($decodedTokenData['branch_id'])) {
                $resolvedBranch = Branch::find($decodedTokenData['branch_id']);
                $branchId = $resolvedBranch?->id;
            }
            if (!$branchId && !empty($decodedTokenData['branch_code'])) {
                $resolvedBranch = Branch::where('code', $decodedTokenData['branch_code'])->first();
                $branchId = $resolvedBranch?->id;
            }
        }

        // Fallback: if synced by a branch-scoped user and still unassigned
        if (!$branchId && auth()->check() && auth()->user()->isBranchScoped()) {
            $branchId = auth()->user()->branch_id;
        }

        if ($branchId && !$resolvedBranch) {
            $resolvedBranch = Branch::find($branchId);
        }

        // Preserve original full AMAPI raw payload for activity logging before array truncation
        $amapiFullRaw = $rawDeviceArray;

        // Preserve newer location_updated_at or existing local last_status_report if more recent than AMAPI
        $activityLogger = app(DeviceActivityLogger::class);
        $oldPolicyId = $existingDevice?->policy_id;
        $oldAmapiIccIds = $existingDevice ? $activityLogger->extractAmapiIccIds($existingDevice->raw_device_data ?? []) : [];

        $finalStatusReport = $lastReport;
        if ($existingDevice) {
            foreach ([$existingDevice->location_updated_at, $existingDevice->last_status_report] as $localTs) {
                if ($localTs && (!$finalStatusReport || $localTs->gt(\Carbon\Carbon::parse($finalStatusReport)))) {
                    $finalStatusReport = $localTs->format('Y-m-d H:i:s');
                }
            }

            // Preserve telemetry-collected battery events, lastTelemetrySims, lastAppUsage, and networkStatus in raw_device_data
            $existingRaw = $existingDevice->raw_device_data ?? [];
            if (!empty($existingRaw['lastAppUsage']) && empty($rawDeviceArray['lastAppUsage'])) {
                $rawDeviceArray['lastAppUsage'] = $existingRaw['lastAppUsage'];
            }
            if (!empty($existingRaw['networkStatus']) && empty($rawDeviceArray['networkStatus'])) {
                $rawDeviceArray['networkStatus'] = $existingRaw['networkStatus'];
            }
            if (array_key_exists('lastTelemetrySims', $existingRaw)) {
                $rawDeviceArray['lastTelemetrySims'] = $existingRaw['lastTelemetrySims'];
            }
            if (!empty($existingRaw['powerManagementEvents'])) {
                $amapiEvents = $rawDeviceArray['powerManagementEvents'] ?? [];
                foreach ($existingRaw['powerManagementEvents'] as $ev) {
                    if (($ev['eventType'] ?? '') === 'BATTERY_LEVEL_COLLECTED') {
                        $amapiEvents[] = $ev;
                    }
                }
                usort($amapiEvents, fn ($a, $b) => strcmp((string)($a['createTime'] ?? ''), (string)($b['createTime'] ?? '')));
                $rawDeviceArray['powerManagementEvents'] = array_slice($amapiEvents, -30);
            }
        }

        $device = Device::updateOrCreate(
            ['device_id' => $deviceId],
            [
                'branch_id' => $branchId,
                'hardware_model' => $model,
                'marketing_name' => $marketingName,
                'brand' => $brand,
                'manufacturer' => $manufacturer,
                'serial_number' => $serial,
                'imei' => $imei ?? $existingDevice?->imei,
                'android_version' => $androidVersion,
                'state' => $gDevice->getState() ?? 'ACTIVE',
                'policy_id' => $policyId,
                'network_info' => $networkInfoArray,
                'memory_info' => $memoryInfo ? json_decode(json_encode($memoryInfo), true) : null,
                'raw_device_data' => $rawDeviceArray,
                'last_status_report' => $finalStatusReport,
                'enrolled_at' => $enrollmentTime ?? now(),
            ]
        );

        // Auto-link DeviceOwner if pre-assigned during Enrollment QR generation and device has no owner yet
        $ownerData = $decodedTokenData['owner'] ?? null;
        if (is_array($ownerData) && !empty($ownerData['nama']) && !empty($ownerData['id_anggota'])) {
            $hasExistingOwner = DeviceOwner::where('device_id', $deviceId)->exists();
            if (!$hasExistingOwner) {
                $departemen = $resolvedBranch
                    ? strtoupper($resolvedBranch->name)
                    : ($decodedTokenData['branch_name'] ?? null);

                DeviceOwner::create([
                    'device_id'  => $deviceId,
                    'nama'       => $ownerData['nama'],
                    'id_anggota' => $ownerData['id_anggota'],
                    'telepon'    => $ownerData['telepon'] ?? null,
                    'departemen' => $departemen,
                    'catatan'    => $ownerData['catatan'] ?? null,
                ]);
            }
        }

        // Import AMAPI power/reboot events from full untruncated payload and detect SIM or policy changes
        $activityLogger->logFromAmapiSync($device, $amapiFullRaw, $oldPolicyId, $oldAmapiIccIds);

        return $device;
    }

    /**
     * Synchronize all enterprise policies from Google AMAPI into local policies table.
     */
    public function syncPolicies(): int
    {
        $policyCount = 0;
        try {
            $policiesResp = $this->amapi->listPolicies();
            $policies = $policiesResp->getPolicies() ?? [];

            // Remove unused 'default' policy from local DB
            \App\Models\Policy::where('policy_id', 'default')->whereDoesntHave('devices')->delete();

            foreach ($policies as $gPolicy) {
                $policyName = $gPolicy->getName();
                $policyId = basename($policyName);

                if ($policyId === 'default') {
                    continue;
                }

                // Auto-heal if statusReportingSettings is missing on Google AMAPI policy
                if ($gPolicy->getStatusReportingSettings() === null) {
                    try {
                        $gPolicy = $this->amapi->enableStatusReportingOnPolicy($policyId);
                    } catch (Exception $e) {
                        Log::warning("DeviceSyncService auto-enable statusReportingSettings failed for {$policyId}: " . $e->getMessage());
                    }
                }

                $rawPolicyArray = json_decode(json_encode($gPolicy), true);
                $existingLocal = \App\Models\Policy::where('policy_id', $policyId)->first();
                $untrustedPolicy = $rawPolicyArray['advancedSecurityOverrides']['untrustedAppsPolicy'] ?? null;
                $airplaneModeState = $rawPolicyArray['deviceRadioState']['airplaneModeState'] ?? null;

                \App\Models\Policy::updateOrCreate(
                    ['policy_id' => $policyId],
                    [
                        'name' => $existingLocal?->name ?: ucwords(str_replace('_', ' ', $policyId)),
                        'camera_disabled' => (bool)$gPolicy->getCameraDisabled(),
                        'wifi_config_disabled' => (bool)$gPolicy->getWifiConfigDisabled(),
                        'factory_reset_disabled' => (bool)$gPolicy->getFactoryResetDisabled(),
                        'install_apps_disabled' => (bool)$gPolicy->getInstallAppsDisabled(),
                        'allow_untrusted_apps' => $untrustedPolicy
                            ? ($untrustedPolicy === 'ALLOW_INSTALL_DEVICE_WIDE')
                            : ($existingLocal?->allow_untrusted_apps ?? false),
                        'safe_boot_disabled' => (bool)$gPolicy->getSafeBootDisabled(),
                        'mobile_networks_config_disabled' => (bool)$gPolicy->getMobileNetworksConfigDisabled(),
                        'airplane_mode_disabled' => $airplaneModeState === 'AIRPLANE_MODE_DISABLED',
                        'location_mode' => $gPolicy->getLocationMode(),
                        'play_store_mode' => $gPolicy->getPlayStoreMode() ?: ($existingLocal?->play_store_mode ?? 'WHITELIST'),
                        'raw_policy_json' => $rawPolicyArray,
                    ]
                );
                $policyCount++;
            }
        } catch (Exception $e) {
            Log::warning("DeviceSyncService syncPolicies error: " . $e->getMessage());
        }

        return $policyCount;
    }
}
