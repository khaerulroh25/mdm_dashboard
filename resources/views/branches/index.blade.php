@extends('layouts.app')

@section('title', 'Master Cabang (Branches)')
@section('page_title', 'Manajemen Master Cabang')

@section('content')
<!-- Dynamic Global Trial Settings Card -->
<div class="card card-mdm border-0 overflow-hidden mb-4">
    <div class="card-header bg-white py-3 px-4 d-flex align-items-center justify-content-between border-bottom flex-wrap gap-2">
        <div>
            <h6 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2">
                <i class="bi bi-gift-fill text-teal"></i>
                <span>Pengaturan Coba Gratis (Pendaftaran Mandiri)</span>
            </h6>
            <span class="text-secondary small">Atur kuota perangkat & durasi default untuk akun Coba Gratis dari <a href="{{ route('register') }}" target="_blank" class="font-mono text-teal">{{ route('register') }}</a></span>
        </div>
        <span class="badge {{ ($trialConfig['enabled'] ?? true) ? 'badge-compliant' : 'bg-secondary text-white' }}">
            {{ ($trialConfig['enabled'] ?? true) ? 'Pendaftaran Aktif' : 'Pendaftaran Ditutup' }}
        </span>
    </div>
    <form action="{{ route('branches.trial-settings') }}" method="POST" class="card-body py-3 px-4 bg-light bg-opacity-50">
        @csrf
        <div class="row g-3 align-items-end">
            <div class="col-12 col-md-3">
                <div class="bg-white p-2 px-3 rounded-3 border">
                    <div class="form-check form-switch mb-0">
                        <input class="form-check-input" type="checkbox" name="trial_enabled" value="1" id="trial_enabled" {{ ($trialConfig['enabled'] ?? true) ? 'checked' : '' }}>
                        <label class="form-check-label fw-semibold small text-dark" for="trial_enabled">
                            Buka Pendaftaran Publik
                        </label>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-2">
                <label for="trial_default_max_devices" class="form-label small fw-semibold text-secondary mb-1">Default Kuota HP</label>
                <input type="number" name="trial_default_max_devices" id="trial_default_max_devices" min="1" max="100" class="form-control form-control-sm font-mono" value="{{ $trialConfig['max_devices'] ?? 2 }}" required>
            </div>
            <div class="col-6 col-md-2">
                <label for="trial_default_duration_days" class="form-label small fw-semibold text-secondary mb-1">Default Durasi (Hari)</label>
                <input type="number" name="trial_default_duration_days" id="trial_default_duration_days" min="1" max="365" class="form-control form-control-sm font-mono" value="{{ $trialConfig['duration_days'] ?? 7 }}" required>
            </div>
            <div class="col-12 col-md-3">
                <label for="trial_upgrade_whatsapp" class="form-label small fw-semibold text-secondary mb-1">No. WhatsApp Upgrade</label>
                <input type="text" name="trial_upgrade_whatsapp" id="trial_upgrade_whatsapp" class="form-control form-control-sm font-mono" value="{{ $trialConfig['whatsapp'] ?? '6285814064274' }}" required>
            </div>
            <div class="col-12 col-md-2">
                <button type="submit" class="btn btn-sm btn-primary w-100 fw-semibold">
                    <i class="bi bi-save me-1"></i> Simpan
                </button>
            </div>
        </div>
    </form>
</div>

<!-- Dynamic Global Billing & Payment Info Settings Card -->
<div class="card card-mdm border-0 overflow-hidden mb-4">
    <div class="card-header bg-white py-3 px-4 d-flex align-items-center justify-content-between border-bottom flex-wrap gap-2">
        <div>
            <h6 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2">
                <i class="bi bi-cash-coin text-teal"></i>
                <span>Pengaturan Tagihan Langganan &amp; Masa Tenggang (4-Tahap)</span>
            </h6>
            <span class="text-secondary small">Tarif default per perangkat aktif (non-Lunas), masa tenggang 3 hari, dan info rekening/QRIS yang tampil otomatis di dashboard cabang</span>
        </div>
        <span class="badge bg-teal-subtle text-teal border border-teal-subtle font-mono">
            Rp {{ number_format($billingConfig['price_per_device'] ?? 20000, 0, ',', '.') }} / HP • Tenggang {{ $billingConfig['grace_days'] ?? 3 }} Hari
        </span>
    </div>
    <form action="{{ route('branches.billing-settings') }}" method="POST" class="card-body py-3 px-4 bg-light bg-opacity-50">
        @csrf
        <div class="row g-3 align-items-end">
            <div class="col-6 col-md-2">
                <label for="billing_default_price_per_device" class="form-label small fw-semibold text-secondary mb-1">Tarif / HP (Rp)</label>
                <input type="number" name="billing_default_price_per_device" id="billing_default_price_per_device" min="0" step="1000" class="form-control form-control-sm font-mono" value="{{ $billingConfig['price_per_device'] ?? 20000 }}" required>
            </div>
            <div class="col-6 col-md-2">
                <label for="billing_default_grace_days" class="form-label small fw-semibold text-secondary mb-1">Masa Tenggang (Hari)</label>
                <input type="number" name="billing_default_grace_days" id="billing_default_grace_days" min="0" max="30" class="form-control form-control-sm font-mono" value="{{ $billingConfig['grace_days'] ?? 3 }}" required>
            </div>
            <div class="col-6 col-md-2">
                <label for="billing_reminder_days_before" class="form-label small fw-semibold text-secondary mb-1">Pengingat Mulai (H-)</label>
                <input type="number" name="billing_reminder_days_before" id="billing_reminder_days_before" min="1" max="30" class="form-control form-control-sm font-mono" value="{{ $billingConfig['reminder_days'] ?? 7 }}" required>
            </div>
            <div class="col-6 col-md-2">
                <label for="billing_suspend_days_after_grace" class="form-label small fw-semibold text-secondary mb-1">Soft-Lock (Hari)</label>
                <input type="number" name="billing_suspend_days_after_grace" id="billing_suspend_days_after_grace" min="1" max="30" class="form-control form-control-sm font-mono" value="{{ $billingConfig['suspend_after_grace'] ?? 4 }}" required>
            </div>
            <div class="col-12 col-md-4">
                <label for="billing_payment_info" class="form-label small fw-semibold text-secondary mb-1">Info Rekening / QRIS Pembayaran</label>
                <div class="input-group input-group-sm">
                    <input type="text" name="billing_payment_info" id="billing_payment_info" class="form-control" value="{{ $billingConfig['payment_info'] ?? '' }}" placeholder="BCA 1234567890 a/n Amanin" required>
                    <button type="submit" class="btn btn-primary fw-semibold">
                        <i class="bi bi-save me-1"></i> Simpan
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

<div class="card card-mdm border-0 overflow-hidden mb-4">
    <div class="card-header bg-white py-3 px-4 d-flex align-items-center justify-content-between border-bottom flex-wrap gap-2">
        <div>
            <h5 class="fw-bold mb-0 text-dark">Daftar Master Cabang ({{ $branches->total() }})</h5>
            <span class="text-secondary small">Kelola data cabang operasional untuk isolasi pengelolaan perangkat dan penempatan admin cabang</span>
        </div>
        <div>
            <a href="{{ route('branches.create') }}" class="btn btn-sm btn-primary d-flex align-items-center gap-1">
                <i class="bi bi-building-add"></i>
                <span>Tambah Cabang Baru</span>
            </a>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-tosca">
                <tr>
                    <th scope="col" class="ps-4">No</th>
                    <th scope="col">Kode Cabang</th>
                    <th scope="col">Nama Cabang</th>
                    <th scope="col">Enterprise & Policy</th>
                    <th scope="col">Kontak Darurat</th>
                    <th scope="col">Perangkat Aktif</th>
                    <th scope="col">Tagihan &amp; Jatuh Tempo</th>
                    <th scope="col">Akun Cabang</th>
                    <th scope="col">Status</th>
                    <th scope="col" class="text-end pe-4">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($branches as $index => $branch)
                <tr>
                    <td class="ps-4 text-secondary small">{{ $branches->firstItem() + $index }}</td>
                    <td>
                        <span class="badge bg-teal-subtle text-teal border border-teal-subtle font-mono fw-bold px-2 py-1">
                            {{ $branch->code }}
                        </span>
                    </td>
                    <td>
                        <div class="fw-bold text-dark d-flex align-items-center gap-1 flex-wrap">
                            <span>{{ $branch->name }}</span>
                            @if($branch->is_trial)
                                @if($branch->isTrialExpired())
                                    <span class="badge bg-danger text-white" style="font-size: 10px;">TRIAL EXPIRED</span>
                                @else
                                    <span class="badge bg-warning text-dark" style="font-size: 10px;">TRIAL • {{ $branch->trialDaysRemaining() }} Hari</span>
                                @endif
                            @endif
                        </div>
                        @if($branch->address)
                            <div class="text-secondary small text-truncate" style="max-width: 260px;">{{ $branch->address }}</div>
                        @endif
                        @if($branch->is_trial && $branch->trial_ends_at)
                            <div class="text-muted" style="font-size: 11px;">Berakhir: {{ $branch->trial_ends_at->timezone('Asia/Jakarta')->format('d M Y') }}</div>
                        @endif
                    </td>
                    <td>
                        <div class="small fw-semibold text-dark">
                            <i class="bi bi-building text-teal me-1"></i>{{ $branch->enterprise->name ?? 'Default (Active)' }}
                        </div>
                        <span class="badge bg-secondary bg-opacity-10 text-secondary font-mono" style="font-size: 11px;">
                            {{ $branch->default_policy_id ?: 'Mode_kiosk' }}
                        </span>
                    </td>
                    <td>
                        @if($branch->contact_phone)
                            <span class="font-mono small text-dark">
                                <i class="bi bi-telephone text-teal me-1"></i>{{ $branch->contact_phone }}
                            </span>
                        @else
                            <span class="text-muted small">-</span>
                        @endif
                    </td>
                    <td>
                        <a href="{{ route('devices.index', ['branch_id' => $branch->id]) }}" class="text-decoration-none">
                            <span class="badge bg-light text-dark border font-mono">
                                <i class="bi bi-phone text-teal me-1"></i> {{ $branch->active_devices_count }} / {{ $branch->max_devices !== null ? $branch->max_devices : '∞' }}
                            </span>
                        </a>
                        @if($branch->devices_count > $branch->active_devices_count)
                            <span class="text-muted small ms-1">({{ $branch->devices_count }} total)</span>
                        @endif
                    </td>
                    <td>
                        @php
                            $bStage = $branch->getBillingStage();
                            $bBill = $branch->calculateCurrentBill($branch->billable_devices_count);
                            $waBillUrl = $branch->getWhatsappBillingReminderUrl($branch->billable_devices_count);
                        @endphp
                        @if($branch->is_trial)
                            <span class="text-muted small">Mode Trial</span>
                        @else
                            <div class="fw-bold text-dark font-mono small">{{ $bBill['formatted_total'] }}</div>
                            <div class="text-muted" style="font-size: 11px;">
                                {{ $bBill['type'] === 'flat' ? 'Paket Flat' : "{$bBill['devices_count']} HP × {$bBill['formatted_unit']}" }}
                            </div>
                            <div class="mt-1">
                                @if($bStage['stage'] === 'active')
                                    <span class="badge badge-compliant" style="font-size: 10px;">AKTIF s/d {{ $bStage['due_date']->timezone('Asia/Jakarta')->format('d M Y') }}</span>
                                @elseif($bStage['stage'] === 'reminder')
                                    <span class="badge bg-warning text-dark" style="font-size: 10px;">{{ $bStage['label'] }} ({{ $bStage['due_date']->timezone('Asia/Jakarta')->format('d M') }})</span>
                                @elseif($bStage['stage'] === 'grace')
                                    <span class="badge bg-danger bg-opacity-75 text-white" style="font-size: 10px;">{{ $bStage['label'] }}</span>
                                @elseif($bStage['stage'] === 'restricted')
                                    <span class="badge bg-danger text-white" style="font-size: 10px;">SOFT-LOCK (H+{{ $bStage['overdue_days'] }})</span>
                                @elseif($bStage['stage'] === 'suspended')
                                    <span class="badge bg-dark text-warning" style="font-size: 10px;">SUSPENDED (H+{{ $bStage['overdue_days'] }})</span>
                                @else
                                    <span class="badge bg-light text-secondary border" style="font-size: 10px;">Belum Diset Jatuh Tempo</span>
                                @endif
                            </div>
                        @endif
                    </td>
                    <td>
                        <span class="badge bg-light text-secondary border font-mono">
                            <i class="bi bi-people me-1"></i> {{ $branch->users_count }} Akun
                        </span>
                    </td>
                    <td>
                        @if($branch->is_active)
                            <span class="badge badge-compliant">
                                <i class="bi bi-check-circle-fill me-1"></i> AKTIF
                            </span>
                        @else
                            <span class="badge bg-secondary text-white">
                                <i class="bi bi-slash-circle me-1"></i> NONAKTIF
                            </span>
                        @endif
                    </td>
                    <td class="text-end pe-4">
                        <div class="d-flex justify-content-end gap-1 flex-wrap">
                            @if($branch->is_trial)
                            <form action="{{ route('branches.upgrade', $branch->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Upgrade cabang {{ $branch->name }} ke akun penuh (Non-Trial, aktif 30 hari)?')">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-success" title="Upgrade ke Akun Penuh (Non-Trial)">
                                    <i class="bi bi-arrow-up-circle me-1"></i> Upgrade
                                </button>
                            </form>
                            @else
                                @if(!$branch->subscription_ends_at)
                                <form action="{{ route('branches.start-billing', $branch->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Aktifkan jatuh tempo perdana (+7 hari) untuk {{ $branch->name }}? Banner pengingat halus akan mulai tampil di dashboard cabang.')">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-warning text-dark" title="Aktifkan Jadwal Tagihan (+7 Hari Pengingat)">
                                        <i class="bi bi-bell-fill"></i> Mulai Tagih
                                    </button>
                                </form>
                                @endif
                                @if(!empty($waBillUrl))
                                <a href="{{ $waBillUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-success" title="Kirim Tagihan via WhatsApp">
                                    <i class="bi bi-whatsapp"></i>
                                </a>
                                @endif
                                <button type="button" class="btn btn-sm btn-success" title="Catat Pembayaran & Perpanjang +30 Hari"
                                    data-bs-toggle="modal" data-bs-target="#payModal{{ $branch->id }}">
                                    <i class="bi bi-check2-circle"></i> Bayar
                                </button>
                            @endif
                            <a href="{{ route('devices.index', ['branch_id' => $branch->id]) }}" class="btn btn-sm btn-outline-secondary" title="Lihat Perangkat Cabang Ini">
                                <i class="bi bi-phone"></i>
                            </a>
                            <a href="{{ route('branches.edit', $branch->id) }}" class="btn btn-sm btn-outline-teal" title="Edit Cabang">
                                <i class="bi bi-pencil-square me-1"></i> Edit
                            </a>
                            @if($branch->devices_count === 0 && $branch->users_count === 0)
                            <form action="{{ route('branches.destroy', $branch->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus cabang {{ $branch->name }} ({{ $branch->code }})?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus Cabang">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="text-center py-5 text-secondary">
                        <i class="bi bi-building text-muted fs-1 d-block mb-2"></i>
                        Belum ada cabang yang terdaftar. Klik <strong>Tambah Cabang Baru</strong> untuk memulai.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($branches->hasPages())
    <div class="card-footer bg-white border-top py-3 px-4">
        {{ $branches->links('pagination::bootstrap-5') }}
    </div>
    @endif
</div>

@foreach($branches as $branch)
    @if(!$branch->is_trial)
    @php $mBill = $branch->calculateCurrentBill($branch->billable_devices_count); @endphp
    <div class="modal fade" id="payModal{{ $branch->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <form action="{{ route('branches.record-payment', $branch->id) }}" method="POST">
                    @csrf
                    <div class="modal-header bg-success text-white border-0">
                        <h6 class="modal-title fw-bold">
                            <i class="bi bi-cash-stack me-1"></i> Catat Pembayaran — {{ $branch->name }}
                        </h6>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="p-3 bg-light rounded-3 border mb-3 small">
                            <div><strong>Perangkat Aktif Tertagih:</strong> {{ $mBill['devices_count'] }} HP</div>
                            <div><strong>Perhitungan Otomatis:</strong> {{ $mBill['type'] === 'flat' ? 'Paket Flat' : "{$mBill['devices_count']} × {$mBill['formatted_unit']}" }} = <strong class="text-teal">{{ $mBill['formatted_total'] }}</strong></div>
                        </div>
                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label class="form-label small fw-semibold text-secondary">Nominal Diterima (Rp)</label>
                                <input type="number" name="total_amount" class="form-control form-control-sm font-mono" value="{{ $mBill['total_amount'] }}" min="0" required>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label small fw-semibold text-secondary">Perpanjang Masa Aktif (Hari)</label>
                                <input type="number" name="extend_days" class="form-control form-control-sm font-mono" value="30" min="1" max="365" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold text-secondary">Metode Pembayaran</label>
                                <input type="text" name="payment_method" class="form-control form-control-sm" value="Transfer Bank" placeholder="Transfer Bank / QRIS / Tunai">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold text-secondary">Catatan (Opsional)</label>
                                <input type="text" name="notes" class="form-control form-control-sm" placeholder="Contoh: Transfer BCA tgl 5 Des">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer bg-light border-top">
                        <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-sm btn-success fw-semibold">
                            <i class="bi bi-check-circle me-1"></i> Konfirmasi Lunas &amp; Perpanjang
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif
@endforeach
@endsection
