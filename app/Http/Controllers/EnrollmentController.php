<?php

namespace App\Http\Controllers;

use Exception;
use Illuminate\Http\Request;
use App\Models\Policy;
use App\Models\Branch;
use App\Models\Enterprise;
use App\Models\AuditLog;
use App\Services\AndroidManagementService;
use App\Services\QrCodeService;

class EnrollmentController extends Controller
{
    protected AndroidManagementService $amapi;
    protected QrCodeService $qrService;

    public function __construct(AndroidManagementService $amapi, QrCodeService $qrService)
    {
        $this->amapi = $amapi;
        $this->qrService = $qrService;
    }

    /**
     * Show enrollment policy selection form.
     */
    public function index()
    {
        $user = auth()->user();
        $activeEnterprise = Enterprise::getActiveEnterprise();

        $selectedBranch = null;
        $defaultPolicy = 'Mode_kiosk';

        if ($user->isBranchScoped() && $user->branch) {
            $selectedBranch = $user->branch->load('enterprise');
            $defaultPolicy = $selectedBranch->getEffectivePolicyId();
            $branches = collect([$selectedBranch]);
            $enterprises = collect();
        } else {
            $branches = Branch::with('enterprise')->where('is_active', true)->orderBy('name')->get();
            $enterprises = Enterprise::orderByDesc('is_active')->orderBy('name')->get();
        }

        $policies = Policy::where('policy_id', '!=', 'Lunas')->get();
        $suggestedId = app(\App\Services\MemberIdGeneratorService::class)->previewNextId();

        return view('enrollment.index', compact('policies', 'branches', 'enterprises', 'selectedBranch', 'activeEnterprise', 'defaultPolicy', 'suggestedId'));
    }

    /**
     * Return next preview candidate member ID.
     */
    public function previewId()
    {
        $suggestedId = app(\App\Services\MemberIdGeneratorService::class)->previewNextId();
        return response()->json(['id' => $suggestedId]);
    }

    /**
     * Generate an enrollment token and QR code for onboarding devices.
     */
    public function generate(Request $request)
    {
        $validated = $request->validate([
            'policy_id'     => ['nullable', 'string'],
            'enterprise_id' => ['nullable', 'string'],
            'branch_id'     => ['nullable', 'exists:branches,id'],
            'owner_name'    => ['nullable', 'string', 'max:150'],
            'id_anggota'    => ['nullable', 'string', 'max:100'],
            'manual_id'     => ['nullable', 'boolean'],
            'owner_phone'   => ['nullable', 'string', 'max:50'],
            'owner_notes'   => ['nullable', 'string', 'max:250'],
        ]);

        $user = auth()->user();
        $branchId = $user->isBranchScoped() ? $user->branch_id : ($validated['branch_id'] ?? null);
        $branch = $branchId ? Branch::with('enterprise')->find($branchId) : null;

        if ($branch) {
            if ($branch->isTrialExpired()) {
                return back()->with('error', 'Masa Coba Gratis cabang Anda telah berakhir. Silakan hubungi tim KitaPantau untuk upgrade akun.');
            }
            $billing = $branch->getBillingStage();
            if ($billing['is_restricted'] || $billing['is_suspended']) {
                $bill = $branch->calculateCurrentBill();
                return back()->with('error', "Pembuatan QR Enrollment dikunci sementara karena tagihan langganan cabang ({$bill['formatted_total']}) melewati masa tenggang. Silakan konfirmasi pembayaran ke Admin KitaPantau.");
            }
            if ($branch->hasReachedDeviceQuota()) {
                $used = $branch->activeDevices()->count();
                return back()->with('error', "Kuota perangkat cabang Anda sudah penuh ({$used}/{$branch->max_devices} perangkat). Lepaskan perangkat uji coba terlebih dahulu atau hubungi tim KitaPantau untuk menambah kuota.");
            }
        }

        // Determine target enterprise ID
        $targetEnterpriseId = null;
        if ($branch) {
            $targetEnterpriseId = $branch->getEffectiveEnterpriseId();
        } elseif (!empty($validated['enterprise_id'])) {
            $targetEnterpriseId = $validated['enterprise_id'];
        }

        // Determine effective policy ID
        $policyId = !empty($validated['policy_id'])
            ? $validated['policy_id']
            : ($branch ? $branch->getEffectivePolicyId() : 'Mode_kiosk');

        $ownerPreview = null;
        if (!empty($validated['owner_name'])) {
            // Generate atomic sequential ID with race condition protection (YYYYMMDD0001)
            $finalId = app(\App\Services\MemberIdGeneratorService::class)->generateNextId();

            $ownerPreview = [
                'nama'       => trim($validated['owner_name']),
                'id_anggota' => $finalId,
                'telepon'    => !empty($validated['owner_phone']) ? trim($validated['owner_phone']) : null,
                'catatan'    => !empty($validated['owner_notes']) ? trim($validated['owner_notes']) : null,
            ];
        }

        $tokenMeta = [];
        if ($branch) {
            $tokenMeta['branch_id'] = $branch->id;
            $tokenMeta['branch_code'] = $branch->code;
            $tokenMeta['branch_name'] = $branch->name;
        }
        if ($ownerPreview) {
            $tokenMeta['owner'] = $ownerPreview;
        }

        $additionalData = !empty($tokenMeta) ? json_encode($tokenMeta) : null;
        // Enforce single-use QR tokens for quota-limited or trial branches to prevent quota bypass
        $oneTimeOnly = ($ownerPreview !== null) || ($branch && ($branch->is_trial || $branch->max_devices !== null));

        try {
            $token = $this->amapi->createEnrollmentToken(
                $policyId,
                604800,
                $additionalData,
                $oneTimeOnly,
                $targetEnterpriseId
            );

            $qrPayload = $token->getQrCode();
            $base64Image = $this->qrService->generateBase64Qr($qrPayload, 320, 10);
            $expiration = $token->getExpirationTimestamp();
            $tokenName = $token->getName();
            $tokenValue = $token->getValue();

            // Find target enterprise model for display
            $targetEnterpriseRecord = Enterprise::where('enterprise_id', $targetEnterpriseId)->first()
                ?? Enterprise::getActiveEnterprise();

            AuditLog::log('GENERATE_ENROLLMENT_TOKEN', 'Policy', $policyId, [
                'token_name'    => $tokenName,
                'enterprise_id' => $targetEnterpriseId,
                'expiration'    => $expiration,
                'branch_id'     => $branch?->id,
                'branch_code'   => $branch?->code,
                'owner_preset'  => $ownerPreview,
                'one_time'      => $oneTimeOnly,
            ]);

            $policy = Policy::where('policy_id', $policyId)->first();

            return view('enrollment.show', compact(
                'base64Image',
                'token',
                'tokenValue',
                'expiration',
                'policy',
                'branch',
                'ownerPreview',
                'oneTimeOnly',
                'qrPayload',
                'targetEnterpriseRecord'
            ));

        } catch (Exception $e) {
            return back()->with('error', "Gagal membuat enrollment token AMAPI: " . $e->getMessage());
        }
    }
}
