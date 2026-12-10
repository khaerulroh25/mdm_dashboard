@php
    $tbUser = auth()->user();
    $tbBranch = ($tbUser && $tbUser->isBranchScoped()) ? $tbUser->branch : null;
@endphp
@if($tbBranch && $tbBranch->is_trial)
    @php
        $tbConfig = \App\Models\AppSetting::trialConfig();
        $tbUsed = $tbBranch->activeDevices()->count();
        $tbMax = $tbBranch->max_devices;
        $tbExpired = $tbBranch->isTrialExpired();
        $tbDays = $tbBranch->trialDaysRemaining();
        $tbWaText = rawurlencode("Halo Tim KitaPantau, saya ingin upgrade akun Coba Gratis ({$tbBranch->name} / {$tbBranch->code}) ke paket penuh.");
        $tbWaUrl = "https://wa.me/{$tbConfig['whatsapp']}?text={$tbWaText}";
    @endphp
    <div class="alert {{ $tbExpired ? 'alert-danger' : 'alert-warning' }} border-0 shadow-sm rounded-3 py-2 px-3 mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div class="d-flex align-items-center gap-2 small">
            <i class="bi {{ $tbExpired ? 'bi-exclamation-octagon-fill text-danger' : 'bi-hourglass-split text-warning' }} fs-5"></i>
            <div>
                @if($tbExpired)
                    <strong>Masa Coba Gratis Berakhir!</strong>
                    <span class="ms-1">Pembuatan QR & kontrol kunci dinonaktifkan sementara. Anda masih bisa melihat data atau melepas perangkat uji coba (Lunas).</span>
                @else
                    <strong>Mode Coba Gratis Aktif</strong>
                    <span class="ms-1">• Sisa <strong>{{ $tbDays }} hari</strong> (s/d {{ $tbBranch->trial_ends_at?->timezone('Asia/Jakarta')->format('d M Y') }})</span>
                    <span class="ms-1">• Kuota: <strong>{{ $tbUsed }} / {{ $tbMax ?? '∞' }} perangkat</strong></span>
                @endif
            </div>
        </div>
        <a href="{{ $tbWaUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm {{ $tbExpired ? 'btn-danger' : 'btn-success' }} fw-semibold d-inline-flex align-items-center gap-1">
            <i class="bi bi-whatsapp"></i>
            <span>Upgrade Akun</span>
        </a>
    </div>
@endif
