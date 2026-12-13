<?php

namespace App\Services;

use Exception;
use Google\Client;
use Google\Service\AndroidManagement;
use Google\Service\AndroidManagement\Command;
use Google\Service\AndroidManagement\Policy;
use Google\Service\AndroidManagement\EnrollmentToken;
use Google\Service\AndroidManagement\ApplicationPolicy;
use Google\Service\AndroidManagement\WebToken;
use Illuminate\Support\Facades\Log;

class AndroidManagementService
{
    protected AndroidManagement $service;
    protected string $enterpriseId;

    public function __construct()
    {
        $credentialsPath = config('amapi.credentials_path');

        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('enterprises')) {
                $activeEnt = \App\Models\Enterprise::getActiveEnterprise();
                $this->enterpriseId = $activeEnt?->enterprise_id ?: config('amapi.enterprise_id');
            } else {
                $this->enterpriseId = config('amapi.enterprise_id');
            }
        } catch (\Throwable $e) {
            $this->enterpriseId = config('amapi.enterprise_id');
        }

        if (!file_exists($credentialsPath)) {
            throw new Exception("AMAPI Service Account credentials file not found at: {$credentialsPath}");
        }

        $client = new Client();
        $client->setAuthConfig($credentialsPath);
        $client->addScope(AndroidManagement::ANDROIDMANAGEMENT);

        $this->service = new AndroidManagement($client);
    }

    /**
     * Get the raw Google AndroidManagement service instance.
     */
    public function getService(): AndroidManagement
    {
        return $this->service;
    }

    public function getEnterpriseId(): string
    {
        return $this->enterpriseId;
    }

    /**
     * Extract enterprise resource name (enterprises/LCxxxx) from a device name or resource path.
     */
    public function extractEnterpriseFromDeviceName(string $deviceName): ?string
    {
        if (preg_match('#^(enterprises/[^/]+)#', $deviceName, $matches)) {
            return $matches[1];
        }
        return null;
    }

    /**
     * Normalize device resource name.
     */
    public function formatDeviceName(string $deviceId): string
    {
        if (str_starts_with($deviceId, 'enterprises/')) {
            return $deviceId;
        }
        return "{$this->enterpriseId}/devices/{$deviceId}";
    }

    /**
     * Normalize policy resource name.
     */
    public function formatPolicyName(string $policyId, ?string $enterpriseId = null): string
    {
        if (str_starts_with($policyId, 'enterprises/')) {
            return $policyId;
        }
        $ent = $enterpriseId ?: $this->enterpriseId;
        return "{$ent}/policies/{$policyId}";
    }

    // =========================================================================
    // DEVICE FLEET MANAGEMENT
    // =========================================================================

    /**
     * List all devices under the enterprise.
     */
    public function listDevices(int $pageSize = 100, ?string $pageToken = null, ?string $enterpriseId = null)
    {
        $targetEnterprise = $enterpriseId ?: $this->enterpriseId;
        $optParams = ['pageSize' => $pageSize];
        if ($pageToken) {
            $optParams['pageToken'] = $pageToken;
        }

        return $this->service->enterprises_devices->listEnterprisesDevices(
            $targetEnterprise,
            $optParams
        );
    }

    /**
     * Get detailed information for a single device.
     */
    public function getDevice(string $deviceId)
    {
        $deviceName = $this->formatDeviceName($deviceId);
        return $this->service->enterprises_devices->get($deviceName);
    }

    /**
     * Update the assigned policy on a specific device.
     */
    public function patchDevicePolicy(string $deviceId, string $policyId)
    {
        $deviceName = $this->formatDeviceName($deviceId);
        $deviceEnt = $this->extractEnterpriseFromDeviceName($deviceName) ?: $this->enterpriseId;
        $policyName = $this->formatPolicyName($policyId, $deviceEnt);

        $device = $this->getDevice($deviceName);
        $device->setPolicyName($policyName);

        return $this->service->enterprises_devices->patch($deviceName, $device);
    }

    /**
     * Unenroll / delete a device from management.
     */
    public function unenrollDevice(string $deviceId): bool
    {
        try {
            $deviceName = $this->formatDeviceName($deviceId);
            $this->service->enterprises_devices->delete($deviceName);
            return true;
        } catch (Exception $e) {
            Log::error("AMAPI unenrollDevice error for {$deviceId}: " . $e->getMessage());
            return false;
        }
    }

    // =========================================================================
    // REMOTE COMMAND EXECUTION
    // =========================================================================

    /**
     * Issue remote command to a device.
     * Supported types: LOCK, REBOOT, RESET_PASSWORD, START_LOST_MODE, STOP_LOST_MODE
     */
    public function issueCommand(string $deviceId, string $type, array $params = [])
    {
        $deviceName = $this->formatDeviceName($deviceId);
        $commandData = ['type' => strtoupper($type)];

        switch ($commandData['type']) {
            case 'START_LOST_MODE':
                $lostParams = [];
                if (!empty($params['lostMessage'])) {
                    $lostParams['lostMessage'] = [
                        'defaultMessage' => $params['lostMessage']
                    ];
                }
                if (!empty($params['lostPhoneNumber'])) {
                    $lostParams['lostPhoneNumber'] = [
                        'defaultMessage' => $params['lostPhoneNumber']
                    ];
                }
                if (!empty($params['lostEmailAddress'])) {
                    $lostParams['lostEmailAddress'] = $params['lostEmailAddress'];
                }
                if (!empty($params['lostStreetAddress'])) {
                    $lostParams['lostStreetAddress'] = [
                        'defaultMessage' => $params['lostStreetAddress']
                    ];
                }
                $commandData['startLostModeParams'] = $lostParams;
                break;

            case 'STOP_LOST_MODE':
                $commandData['stopLostModeParams'] = new \stdClass();
                break;

            case 'RESET_PASSWORD':
                $commandData['newPassword'] = $params['newPassword'] ?? '';
                $commandData['resetPasswordFlags'] = $params['resetPasswordFlags'] ?? ['LOCK_NOW', 'REQUIRE_ENTRY'];
                break;

            case 'LOCK':
            case 'REBOOT':
                // No extra parameters required
                break;

            default:
                throw new Exception("Unsupported command type: {$type}");
        }

        $command = new Command($commandData);
        return $this->service->enterprises_devices->issueCommand($deviceName, $command);
    }

    // =========================================================================
    // POLICY MANAGEMENT
    // =========================================================================

    /**
     * List all policies in enterprise.
     */
    public function listPolicies(int $pageSize = 100)
    {
        return $this->service->enterprises_policies->listEnterprisesPolicies(
            $this->enterpriseId,
            ['pageSize' => $pageSize]
        );
    }

    /**
     * Get single policy definition.
     */
    public function getPolicy(string $policyId): Policy
    {
        $policyName = $this->formatPolicyName($policyId);
        return $this->service->enterprises_policies->get($policyName);
    }

    /**
     * Default status reporting settings so IMEI, battery, and hardware telemetry are always collected.
     */
    public function defaultStatusReportingSettings(): array
    {
        return [
            'applicationReportsEnabled' => true,
            'softwareInfoEnabled' => true,
            'networkInfoEnabled' => true,
            'hardwareStatusEnabled' => true,
            'deviceSettingsEnabled' => true,
            'memoryInfoEnabled' => true,
            'powerManagementEventsEnabled' => true,
            'displayInfoEnabled' => true,
        ];
    }

    /**
     * Enable statusReportingSettings on an existing policy using updateMask
     * so no other policy fields (kiosk apps, playStoreMode, security overrides) are modified.
     */
    public function enableStatusReportingOnPolicy(string $policyId): Policy
    {
        $policyName = $this->formatPolicyName($policyId);
        $policy = new Policy([
            'statusReportingSettings' => $this->defaultStatusReportingSettings(),
        ]);

        return $this->service->enterprises_policies->patch($policyName, $policy, [
            'updateMask' => 'statusReportingSettings',
        ]);
    }

    /**
     * Update only locationMode on an existing policy using updateMask
     * so no other policy fields (applications, restrictions, kiosk settings) are modified.
     */
    public function updatePolicyLocationMode(string $policyId, string $locationMode): Policy
    {
        $policyName = $this->formatPolicyName($policyId);
        $policy = new Policy([
            'locationMode' => $locationMode,
        ]);

        return $this->service->enterprises_policies->patch($policyName, $policy, [
            'updateMask' => 'locationMode',
        ]);
    }

    /**
     * Update only cellular/network reset & airplane mode protection fields using updateMask
     * so no other policy fields (applications, locationMode, FRP, kiosk settings) are modified.
     */
    public function updatePolicyNetworkProtection(
        string $policyId,
        bool $mobileNetworksConfigDisabled,
        bool $airplaneModeDisabled
    ): Policy {
        $policyName = $this->formatPolicyName($policyId);
        $policy = new Policy([
            'mobileNetworksConfigDisabled' => $mobileNetworksConfigDisabled,
            'networkResetDisabled'         => $mobileNetworksConfigDisabled,
            'deviceRadioState'             => [
                'airplaneModeState' => $airplaneModeDisabled ? 'AIRPLANE_MODE_DISABLED' : 'AIRPLANE_MODE_USER_CHOICE',
            ],
        ]);

        return $this->service->enterprises_policies->patch($policyName, $policy, [
            'updateMask' => 'mobileNetworksConfigDisabled,networkResetDisabled,deviceRadioState.airplaneModeState',
        ]);
    }

    /**
     * Partially patch specific policy hardening fields using an explicit updateMask
     * so all other policy fields (applications, locationMode, FRP, etc.) remain untouched.
     */
    public function patchPolicyFields(string $policyId, array $fields, array $updateMask): Policy
    {
        $policyName = $this->formatPolicyName($policyId);
        $policy = new Policy($fields);

        return $this->service->enterprises_policies->patch($policyName, $policy, [
            'updateMask' => implode(',', $updateMask),
        ]);
    }

    /**
     * Create or patch an existing policy with array config while preserving existing applications
     * and ensuring statusReportingSettings is always active.
     */
    public function createOrPatchPolicy(string $policyId, array $policyData): Policy
    {
        $policyName = $this->formatPolicyName($policyId);

        $policyData['statusReportingSettings'] = array_merge(
            $this->defaultStatusReportingSettings(),
            $policyData['statusReportingSettings'] ?? []
        );

        if (!array_key_exists('applications', $policyData)) {
            try {
                $existing = $this->getPolicy($policyId);
                $existingApps = $existing->getApplications();
                if (!empty($existingApps)) {
                    $policyData['applications'] = json_decode(json_encode($existingApps), true);
                }
            } catch (Exception $e) {
                // Policy does not exist yet on AMAPI; safe to proceed
            }
        }

        if ($policyId === 'Lunas') {
            unset($policyData['frpAdminEmails']);
        } elseif (!array_key_exists('frpAdminEmails', $policyData) || empty($policyData['frpAdminEmails'])) {
            $policyData['frpAdminEmails'] = ['devicekontrol450@gmail.com'];
        }

        $policy = new Policy($policyData);

        return $this->service->enterprises_policies->patch($policyName, $policy);
    }

    /**
     * Delete policy from AMAPI.
     */
    public function deletePolicy(string $policyId): bool
    {
        try {
            $policyName = $this->formatPolicyName($policyId);
            $this->service->enterprises_policies->delete($policyName);
            return true;
        } catch (Exception $e) {
            Log::error("AMAPI deletePolicy error for {$policyId}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Build the ApplicationPolicy entry for a given package, including explicit
     * permission grants & tamper protection for the KitaPantau Location Agent.
     */
    public function buildApplicationPolicyEntry(string $packageName, string $installType = 'AVAILABLE'): array
    {
        $entry = [
            'packageName' => $packageName,
            'installType' => $installType,
            'defaultPermissionPolicy' => 'GRANT',
        ];

        if ($packageName === 'com.amanin.mdm.locationagent') {
            $entry['autoUpdateMode'] = 'AUTO_UPDATE_HIGH_PRIORITY';
            $entry['minimumVersionCode'] = 16;
            if ($installType !== 'KIOSK') {
                $entry['userControlSettings'] = 'USER_CONTROL_DISALLOWED';
            }
            $entry['managedConfiguration'] = [
                'kiosk_lock_mode' => ($installType === 'KIOSK'),
            ];
            $entry['permissionGrants'] = [
                ['permission' => 'android.permission.ACCESS_FINE_LOCATION', 'policy' => 'GRANT'],
                ['permission' => 'android.permission.ACCESS_COARSE_LOCATION', 'policy' => 'GRANT'],
                ['permission' => 'android.permission.ACCESS_BACKGROUND_LOCATION', 'policy' => 'GRANT'],
                ['permission' => 'android.permission.READ_PHONE_STATE', 'policy' => 'GRANT'],
                ['permission' => 'android.permission.READ_PHONE_NUMBERS', 'policy' => 'GRANT'],
                ['permission' => 'android.permission.POST_NOTIFICATIONS', 'policy' => 'GRANT'],
            ];
        }

        return $entry;
    }

    /**
     * Add or update an app in a policy's application whitelist.
     */
    public function addAppToPolicy(string $policyId, string $packageName, string $installType = 'AVAILABLE'): Policy
    {
        $policy = $this->getPolicy($policyId);
        $applications = $policy->getApplications() ?? [];

        $validInstallTypes = ['FORCE_INSTALLED', 'AVAILABLE', 'KIOSK', 'BLOCKED'];
        $installType = strtoupper($installType);
        if (!in_array($installType, $validInstallTypes)) {
            $installType = 'AVAILABLE';
        }

        $updated = false;
        $newApplications = [];
        foreach ($applications as $app) {
            $pkg = is_array($app) ? ($app['packageName'] ?? '') : $app->getPackageName();
            $existingType = is_array($app) ? ($app['installType'] ?? '') : $app->getInstallType();

            if ($pkg === $packageName) {
                $newApplications[] = $this->buildApplicationPolicyEntry($packageName, $installType);
                $updated = true;
            } elseif ($installType === 'KIOSK' && $existingType === 'KIOSK') {
                // Only one KIOSK app is allowed per policy in Google AMAPI; skip the old KIOSK web app
                continue;
            } else {
                $newApplications[] = is_array($app) ? $app : json_decode(json_encode($app), true);
            }
        }

        if (!$updated) {
            $newApplications[] = $this->buildApplicationPolicyEntry($packageName, $installType);
        }

        $policy->setApplications($newApplications);
        $updateMask = ['applications'];

        if ($packageName === 'com.amanin.mdm.locationagent') {
            $policy->setLocationMode('LOCATION_ENFORCED');
            $updateMask[] = 'locationMode';
        }

        $policyName = $this->formatPolicyName($policyId);
        return $this->service->enterprises_policies->patch($policyName, $policy, [
            'updateMask' => implode(',', $updateMask),
        ]);
    }

    // =========================================================================
    // ENROLLMENT TOKENS
    // =========================================================================

    /**
     * Create an enrollment token for onboarding devices.
     */
    public function createEnrollmentToken(
        ?string $policyId = null,
        int $durationSeconds = 604800,
        ?string $additionalData = null,
        bool $oneTimeOnly = false,
        ?string $enterpriseId = null
    ): EnrollmentToken {
        $targetEnterprise = $enterpriseId ?: $this->enterpriseId;
        $policyName = $policyId
            ? $this->formatPolicyName($policyId, $targetEnterprise)
            : $this->formatPolicyName('Mode_kiosk', $targetEnterprise);

        $payload = [
            'policyName' => $policyName,
            'duration' => "{$durationSeconds}s",
        ];

        if (!empty($additionalData)) {
            $payload['additionalData'] = $additionalData;
        }

        if ($oneTimeOnly) {
            $payload['oneTimeOnly'] = true;
        }

        $tokenConfig = new EnrollmentToken($payload);

        return $this->service->enterprises_enrollmentTokens->create(
            $targetEnterprise,
            $tokenConfig
        );
    }

    // =========================================================================
    // MANAGED GOOGLE PLAY & APP METADATA (OFFICIAL)
    // =========================================================================

    /**
     * Create an official Google AMAPI Web Token for embedding Managed Google Play iframe.
     * Note: $parentFrameUrl must be an HTTPS URL.
     */
    public function createWebToken(string $parentFrameUrl, array $features = ['PLAY_SEARCH', 'PRIVATE_APPS', 'WEB_APPS', 'STORE_BUILDER']): WebToken
    {
        $token = new WebToken();
        $token->setParentFrameUrl($parentFrameUrl);
        $token->setEnabledFeatures($features);
        $token->setPermissions(['APPROVE_APPS']);

        return $this->service->enterprises_webTokens->create(
            $this->enterpriseId,
            $token
        );
    }

    /**
     * Fetch official application metadata directly from Google Android Management API.
     */
    public function getApplication(string $packageName)
    {
        try {
            $name = "{$this->enterpriseId}/applications/{$packageName}";
            return $this->service->enterprises_applications->get($name);
        } catch (\Throwable $e) {
            Log::warning("AMAPI getApplication failed for {$packageName}: " . $e->getMessage());
            return null;
        }
    }

    // =========================================================================
    // ENTERPRISE ONBOARDING & CREDENTIALS
    // =========================================================================

    public function getCredentialsPath(): string
    {
        return config('amapi.credentials_path');
    }

    public function getProjectId(): ?string
    {
        $path = $this->getCredentialsPath();
        if (file_exists($path)) {
            $json = json_decode(file_get_contents($path), true);
            return $json['project_id'] ?? null;
        }
        return null;
    }

    public function getServiceAccountEmail(): ?string
    {
        $path = $this->getCredentialsPath();
        if (file_exists($path)) {
            $json = json_decode(file_get_contents($path), true);
            return $json['client_email'] ?? null;
        }
        return null;
    }

    /**
     * Create official signup URL for self-service Enterprise creation.
     */
    public function createSignupUrl(string $callbackUrl): array
    {
        $projectId = $this->getProjectId();
        if (!$projectId) {
            throw new Exception("Google Cloud Project ID tidak ditemukan pada file kredensial Service Account.");
        }

        $signupUrl = $this->service->signupUrls->create([
            'projectId'   => $projectId,
            'callbackUrl' => $callbackUrl,
        ]);

        return [
            'name' => $signupUrl->getName(),
            'url'  => $signupUrl->getUrl(),
        ];
    }

    /**
     * Complete enterprise creation using enterpriseToken and signupUrlName.
     */
    public function completeEnterpriseSignup(string $signupUrlName, string $enterpriseToken, ?string $displayName = null): \Google\Service\AndroidManagement\Enterprise
    {
        $projectId = $this->getProjectId();
        if (!$projectId) {
            throw new Exception("Google Cloud Project ID tidak ditemukan pada file kredensial Service Account.");
        }

        $enterpriseBody = new \Google\Service\AndroidManagement\Enterprise();
        if ($displayName) {
            $enterpriseBody->setEnterpriseDisplayName($displayName);
        }

        return $this->service->enterprises->create($enterpriseBody, [
            'projectId'       => $projectId,
            'signupUrlName'   => $signupUrlName,
            'enterpriseToken' => $enterpriseToken,
        ]);
    }

    /**
     * Fetch raw Enterprise details directly from Google AMAPI.
     */
    public function getEnterpriseDetails(?string $enterpriseId = null): \Google\Service\AndroidManagement\Enterprise
    {
        $id = $enterpriseId ?: $this->enterpriseId;
        return $this->service->enterprises->get($id);
    }

    /**
     * Delete an Enterprise from Google AMAPI.
     */
    public function deleteEnterprise(string $enterpriseId): void
    {
        $this->service->enterprises->delete($enterpriseId);
    }

    /**
     * Test AMAPI API connection.
     */
    public function testConnection(?string $enterpriseId = null): array
    {
        try {
            $id = $enterpriseId ?: $this->enterpriseId;
            $enterprise = $this->getEnterpriseDetails($id);

            return [
                'success'        => true,
                'project_id'     => $this->getProjectId(),
                'client_email'   => $this->getServiceAccountEmail(),
                'enterprise_id'  => $enterprise->getName(),
                'display_name'   => $enterprise->getEnterpriseDisplayName() ?: 'Enterprise',
                'type'           => $enterprise->getEnterpriseType(),
                'contact_email'  => $enterprise->getContactInfo()?->getDataProtectionOfficerEmail(),
                'message'        => 'Koneksi ke Google Android Management API berhasil terhubung!',
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'message' => 'Gagal terhubung ke Google AMAPI: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Clone standard master policies (Mode_kiosk, Gagal_bayar, Lunas) to a target enterprise.
     */
    public function cloneMasterPoliciesToEnterprise(string $targetEnterpriseId): array
    {
        $masterEnterpriseId = \App\Models\Enterprise::where('is_active', true)->value('enterprise_id')
            ?? \App\Models\Enterprise::first()?->enterprise_id
            ?? config('amapi.enterprise_id');

        $policiesToClone = ['Mode_kiosk', 'Gagal_bayar', 'Lunas'];
        $results = [];

        foreach ($policiesToClone as $policyId) {
            try {
                // Fetch master policy from the source master enterprise
                $masterPolicy = $this->service->enterprises_policies->get("{$masterEnterpriseId}/policies/{$policyId}");
                $policyData = (array) $masterPolicy->toSimpleObject();

                // Strip old name and version so Google AMAPI initializes a fresh policy version 1
                unset($policyData['name']);
                unset($policyData['version']);

                $newPolicy = new Policy($policyData);
                $targetPolicyName = "{$targetEnterpriseId}/policies/{$policyId}";

                $patched = $this->service->enterprises_policies->patch($targetPolicyName, $newPolicy);
                $results[$policyId] = [
                    'success' => true,
                    'version' => $patched->getVersion(),
                ];
            } catch (\Throwable $e) {
                Log::error("Failed cloning policy {$policyId} to {$targetEnterpriseId}: " . $e->getMessage());
                $results[$policyId] = [
                    'success' => false,
                    'error'   => $e->getMessage(),
                ];
            }
        }

        return $results;
    }

    /**
     * List all policies registered under a specific enterprise with parsed metadata.
     */
    public function listEnterprisePolicies(string $enterpriseId): array
    {
        try {
            $response = $this->service->enterprises_policies->listEnterprisesPolicies($enterpriseId);
            $policies = $response->getPolicies() ?? [];

            $formatted = [];
            foreach ($policies as $pol) {
                $raw = (array) $pol->toSimpleObject();
                $name = $pol->getName();
                $shortId = basename($name);

                $apps = $raw['applications'] ?? [];
                $kioskApp = null;
                foreach ($apps as $app) {
                    $installType = is_object($app) ? ($app->installType ?? null) : ($app['installType'] ?? null);
                    if ($installType === 'KIOSK') {
                        $kioskApp = is_object($app) ? ($app->packageName ?? null) : ($app['packageName'] ?? null);
                        break;
                    }
                }

                $formatted[] = [
                    'id'                      => $shortId,
                    'name'                    => $name,
                    'short_id'                => $shortId,
                    'version'                 => $pol->getVersion(),
                    'factory_reset_disabled'  => !empty($raw['factoryResetDisabled']),
                    'frp_admin_emails'        => $raw['frpAdminEmails'] ?? [],
                    'location_mode'           => $raw['locationMode'] ?? 'LOCATION_USER_CHOICE',
                    'kiosk_app'               => $kioskApp,
                    'applications_count'      => count($apps),
                    'play_store_mode'         => $raw['playStoreMode'] ?? 'BLACKLIST',
                ];
            }

            return $formatted;
        } catch (\Throwable $e) {
            Log::warning("Failed listing policies for {$enterpriseId}: " . $e->getMessage());
            return [];
        }
    }
}
