<?php

namespace App\Http\Controllers;

use Exception;
use App\Models\Enterprise;
use App\Models\AuditLog;
use App\Services\AndroidManagementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class EnterpriseController extends Controller
{
    protected AndroidManagementService $amapi;

    public function __construct(AndroidManagementService $amapi)
    {
        $this->amapi = $amapi;
    }

    /**
     * Display Enterprise management & Google Cloud integration settings.
     */
    public function index()
    {
        $enterprises = Enterprise::orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        $activeEnterprise = Enterprise::getActiveEnterprise();
        $projectId = $this->amapi->getProjectId();
        $serviceAccountEmail = $this->amapi->getServiceAccountEmail();
        $credentialsPath = $this->amapi->getCredentialsPath();
        $hasCredentials = file_exists($credentialsPath);

        // Run live connection test if credentials exist
        $connectionTest = $hasCredentials ? $this->amapi->testConnection() : [
            'success' => false,
            'message' => 'File kredensial Service Account belum terpasang.',
        ];

        return view('enterprises.index', compact(
            'enterprises',
            'activeEnterprise',
            'projectId',
            'serviceAccountEmail',
            'credentialsPath',
            'hasCredentials',
            'connectionTest'
        ));
    }

    /**
     * Initiate automated Google Managed Play signup URL flow.
     */
    public function initiateSignup(Request $request)
    {
        try {
            $callbackUrl = route('enterprises.callback');
            $signupData = $this->amapi->createSignupUrl($callbackUrl);

            // Store signup URL name in session to match callback
            session(['amapi_signup_url_name' => $signupData['name']]);

            AuditLog::log('INITIATE_ENTERPRISE_SIGNUP', 'Enterprise', null, [
                'signup_url_name' => $signupData['name'],
                'callback_url'    => $callbackUrl,
            ]);

            return redirect()->away($signupData['url']);

        } catch (Exception $e) {
            return back()->with('error', "Gagal memulai pendaftaran Enterprise di Google AMAPI: " . $e->getMessage());
        }
    }

    /**
     * Handle callback from Google Play signup with enterpriseToken.
     */
    public function callback(Request $request)
    {
        $enterpriseToken = $request->query('enterpriseToken');
        $signupUrlName = session('amapi_signup_url_name');

        if (!$enterpriseToken) {
            return redirect()->route('enterprises.index')
                ->with('error', 'Token pendaftaran Enterprise tidak diterima dari Google.');
        }

        if (!$signupUrlName) {
            return redirect()->route('enterprises.index')
                ->with('error', 'Sesi pendaftaran kedaluwarsa. Silakan ulangi pendaftaran Enterprise baru.');
        }

        try {
            $googleEnterprise = $this->amapi->completeEnterpriseSignup($signupUrlName, $enterpriseToken);
            $enterpriseId = $googleEnterprise->getName();

            // Re-fetch full Enterprise resource from Google AMAPI because enterprises.create()
            // often omits enterpriseDisplayName & contactInfo in its immediate response
            $fullEnterprise = $googleEnterprise;
            try {
                $fullEnterprise = $this->amapi->getEnterpriseDetails($enterpriseId);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning("AMAPI post-signup getEnterpriseDetails failed for {$enterpriseId}: " . $e->getMessage());
            }

            $contact = $fullEnterprise->getContactInfo();
            $displayName = $fullEnterprise->getEnterpriseDisplayName()
                ?: $googleEnterprise->getEnterpriseDisplayName()
                ?: 'Enterprise Baru';
            $contactEmail = $contact?->getDataProtectionOfficerEmail()
                ?: $contact?->getEuRepresentativeEmail();
            $contactPhone = $contact?->getDataProtectionOfficerPhone()
                ?: $contact?->getEuRepresentativePhone();

            // Set as active if it's the first or user wants it
            $hasExisting = Enterprise::exists();

            $enterprise = Enterprise::updateOrCreate(
                ['enterprise_id' => $enterpriseId],
                [
                    'name'            => $displayName,
                    'admin_email'     => $contactEmail,
                    'admin_phone'     => $contactPhone,
                    'signup_url_name' => $signupUrlName,
                    'is_active'       => !$hasExisting, // Active if first
                    'metadata'        => [
                        'enterpriseType' => $fullEnterprise->getEnterpriseType() ?: $googleEnterprise->getEnterpriseType(),
                        'managedGooglePlayAccountsEnterpriseType' => $fullEnterprise->getManagedGooglePlayAccountsEnterpriseType() ?: $googleEnterprise->getManagedGooglePlayAccountsEnterpriseType(),
                    ],
                ]
            );

            // Auto-clone standard master policies (Mode_kiosk, Gagal_bayar, Lunas)
            $cloneSummary = $this->amapi->cloneMasterPoliciesToEnterprise($enterprise->enterprise_id);

            session()->forget('amapi_signup_url_name');

            AuditLog::log('CREATE_ENTERPRISE_SUCCESS', 'Enterprise', $enterprise->enterprise_id, [
                'name'            => $enterprise->name,
                'admin_email'     => $enterprise->admin_email,
                'policies_cloned' => $cloneSummary,
            ]);

            return redirect()->route('enterprises.show', $enterprise->id)
                ->with('success', "Enterprise <strong>{$enterprise->name}</strong> ({$enterprise->enterprise_id}) berhasil didaftarkan! Kebijakan master (Mode_kiosk, Gagal_bayar, Lunas) telah otomatis dikloning dan siap digunakan.");

        } catch (Exception $e) {
            return redirect()->route('enterprises.index')
                ->with('error', "Gagal menyelesaikan pendaftaran Enterprise: " . $e->getMessage());
        }
    }

    /**
     * Display detailed Enterprise information, live AMAPI policies, and linked branches.
     */
    public function show($id)
    {
        $enterprise = Enterprise::with('branches')->findOrFail($id);

        $policies = $this->amapi->listEnterprisePolicies($enterprise->enterprise_id);
        $deviceCount = \App\Models\Device::where('device_id', 'LIKE', "{$enterprise->enterprise_id}/%")
            ->where('state', '!=', 'DELETED')
            ->count();

        return view('enterprises.show', compact('enterprise', 'policies', 'deviceCount'));
    }

    /**
     * Pull latest Enterprise display name & contact info from Google AMAPI.
     */
    public function syncDetails($id)
    {
        $enterprise = Enterprise::findOrFail($id);

        try {
            $details = $this->amapi->getEnterpriseDetails($enterprise->enterprise_id);
            $contact = $details->getContactInfo();

            $displayName = $details->getEnterpriseDisplayName() ?: $enterprise->name;
            $contactEmail = $contact?->getDataProtectionOfficerEmail()
                ?: $contact?->getEuRepresentativeEmail()
                ?: $enterprise->admin_email;
            $contactPhone = $contact?->getDataProtectionOfficerPhone()
                ?: $contact?->getEuRepresentativePhone()
                ?: $enterprise->admin_phone;

            $enterprise->update([
                'name'        => $displayName,
                'admin_email' => $contactEmail,
                'admin_phone' => $contactPhone,
                'metadata'    => array_merge($enterprise->metadata ?? [], [
                    'enterpriseType' => $details->getEnterpriseType() ?: ($enterprise->metadata['enterpriseType'] ?? null),
                    'managedGooglePlayAccountsEnterpriseType' => $details->getManagedGooglePlayAccountsEnterpriseType() ?: ($enterprise->metadata['managedGooglePlayAccountsEnterpriseType'] ?? null),
                ]),
            ]);

            AuditLog::log('SYNC_ENTERPRISE_DETAILS', 'Enterprise', $enterprise->enterprise_id, [
                'name'        => $enterprise->name,
                'admin_email' => $enterprise->admin_email,
                'admin_phone' => $enterprise->admin_phone,
            ]);

            return back()->with('success', "Info Enterprise berhasil disinkronkan dari Google AMAPI: <strong>{$enterprise->name}</strong>.");
        } catch (Exception $e) {
            return back()->with('error', 'Gagal menarik detail Enterprise dari Google AMAPI: ' . $e->getMessage());
        }
    }

    /**
     * Re-sync/clone master policies to this specific enterprise.
     */
    public function clonePolicies(Request $request, $id)
    {
        $enterprise = Enterprise::findOrFail($id);

        try {
            $results = $this->amapi->cloneMasterPoliciesToEnterprise($enterprise->enterprise_id);

            AuditLog::log('CLONE_ENTERPRISE_POLICIES', 'Enterprise', $enterprise->enterprise_id, [
                'results' => $results,
            ]);

            return back()->with('success', "Kebijakan master (<strong>Mode_kiosk</strong>, <strong>Gagal_bayar</strong>, <strong>Lunas</strong>) berhasil disinkronkan ke <strong>{$enterprise->name}</strong>.");

        } catch (Exception $e) {
            return back()->with('error', "Gagal menyinkronkan kebijakan ke Google AMAPI: " . $e->getMessage());
        }
    }

    /**
     * Switch the active enterprise.
     */
    public function activate($id)
    {
        $enterprise = Enterprise::findOrFail($id);

        Enterprise::query()->update(['is_active' => false]);
        $enterprise->update(['is_active' => true]);

        AuditLog::log('SWITCH_ACTIVE_ENTERPRISE', 'Enterprise', $enterprise->enterprise_id, [
            'name' => $enterprise->name,
        ]);

        return redirect()->route('enterprises.index')
            ->with('success', "Enterprise aktif berhasil diubah menjadi <strong>{$enterprise->name}</strong> ({$enterprise->enterprise_id}).");
    }

    /**
     * Delete an enterprise (standby only).
     */
    public function destroy(Request $request, $id)
    {
        $enterprise = Enterprise::findOrFail($id);

        if ($enterprise->is_active) {
            return back()->with('error', 'Enterprise yang sedang aktif digunakan tidak dapat dihapus. Silakan alihkan Enterprise aktif ke akun lain terlebih dahulu.');
        }

        // Try deleting from Google AMAPI
        try {
            $this->amapi->deleteEnterprise($enterprise->enterprise_id);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("AMAPI deleteEnterprise failed for {$enterprise->enterprise_id}: " . $e->getMessage());
        }

        $name = $enterprise->name;
        $entId = $enterprise->enterprise_id;
        $enterprise->delete();

        AuditLog::log('DELETE_ENTERPRISE', 'Enterprise', $entId, [
            'name'          => $name,
            'enterprise_id' => $entId,
        ]);

        return redirect()->route('enterprises.index')
            ->with('success', "Enterprise <strong>{$name}</strong> ({$entId}) berhasil dihapus dari sistem dan Google AMAPI.");
    }

    /**
     * Test AMAPI connection.
     */
    public function testConnection(Request $request)
    {
        $result = $this->amapi->testConnection();

        if ($result['success']) {
            return back()->with('success', "<strong>Uji Koneksi Berhasil!</strong> Terhubung ke Google AMAPI (Project: <code>{$result['project_id']}</code>, Enterprise: <code>{$result['enterprise_id']}</code>, Display: {$result['display_name']}).");
        }

        return back()->with('error', $result['message']);
    }

    /**
     * Upload or update Master Service Account JSON file.
     */
    public function uploadCredentials(Request $request)
    {
        $request->validate([
            'credentials_file' => ['required', 'file', 'max:2048'],
        ]);

        $file = $request->file('credentials_file');
        $content = file_get_contents($file->getRealPath());
        $json = json_decode($content, true);

        if (!is_array($json) || empty($json['client_email']) || empty($json['private_key']) || empty($json['project_id'])) {
            return back()->with('error', 'Format file JSON tidak valid. Pastikan file adalah Service Account Key resmi dari Google Cloud (berisi project_id, client_email, dan private_key).');
        }

        try {
            $targetPath = $this->amapi->getCredentialsPath();
            $dir = dirname($targetPath);

            if (!File::isDirectory($dir)) {
                File::makeDirectory($dir, 0755, true);
            }

            File::put($targetPath, $content);

            AuditLog::log('UPDATE_AMAPI_SERVICE_ACCOUNT', 'System', null, [
                'project_id'   => $json['project_id'],
                'client_email' => $json['client_email'],
            ]);

            return back()->with('success', "File kredensial Service Account berhasil diperbarui untuk Google Cloud Project <strong>{$json['project_id']}</strong> ({$json['client_email']}).");

        } catch (Exception $e) {
            return back()->with('error', "Gagal menyimpan file kredensial: " . $e->getMessage());
        }
    }
}
