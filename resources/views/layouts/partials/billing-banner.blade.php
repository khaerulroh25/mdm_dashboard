@php
    $bbUser = auth()->user();
    $bbBranch = ($bbUser && $bbUser->isBranchScoped()) ? $bbUser->branch : null;
@endphp
@if($bbBranch && !$bbBranch->is_trial)
    @php
        $bbStage = $bbBranch->getBillingStage();
    @endphp
    @if(in_array($bbStage['stage'], ['reminder', 'grace', 'restricted'], true))
        @php
            $bbBill = $bbBranch->calculateCurrentBill();
            $bbCfg = \App\Models\AppSetting::billingConfig();
            $bbWaConfirm = $bbBranch->getWhatsappConfirmPaymentUrl($bbBill['devices_count']);
            $bbDueFormatted = $bbStage['due_date']?->timezone('Asia/Jakarta')->format('d M Y');
            $bbRincian = $bbBill['type'] === 'flat'
                ? "Paket Bulanan: {$bbBill['formatted_total']}"
                : "{$bbBill['devices_count']} perangkat aktif × {$bbBill['formatted_unit']} = {$bbBill['formatted_total']}";
        @endphp

        @if($bbStage['stage'] === 'reminder')
            {{-- Stage 1: H-7 s/d H-0 Pengingat Halus --}}
            <div class="alert alert-warning border-0 shadow-sm rounded-3 py-2 px-3 mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div class="d-flex align-items-center gap-2 small">
                    <i class="bi bi-calendar-event-fill text-warning fs-5"></i>
                    <div>
                        <strong>Pengingat Tagihan Langganan ({{ $bbStage['label'] }})</strong>
                        <span class="ms-1">• Jatuh Tempo: <strong>{{ $bbDueFormatted }}</strong></span>
                        <span class="ms-1">• Tagihan: <strong>{{ $bbRincian }}</strong></span>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-sm btn-outline-dark fw-semibold" data-bs-toggle="modal" data-bs-target="#billingInfoModal">
                        <i class="bi bi-bank me-1"></i> Info Bayar
                    </button>
                    <a href="{{ $bbWaConfirm }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-success fw-semibold">
                        <i class="bi bi-whatsapp me-1"></i> Konfirmasi Bayar
                    </a>
                </div>
            </div>
        @elseif($bbStage['stage'] === 'grace')
            {{-- Stage 2: H+1 s/d H+3 Masa Tenggang --}}
            <div class="alert alert-danger border-0 shadow-sm rounded-3 py-2 px-3 mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div class="d-flex align-items-center gap-2 small">
                    <i class="bi bi-exclamation-triangle-fill text-danger fs-5"></i>
                    <div>
                        <strong>Masa Tenggang Tagihan (Terlambat {{ $bbStage['overdue_days'] }} Hari)</strong>
                        <span class="ms-1">• Sisa tenggang <strong>{{ $bbStage['grace_days_left'] }} hari</strong> sebelum fitur QR & kontrol dikunci otomatis.</span>
                        <span class="ms-1">• Tagihan: <strong>{{ $bbRincian }}</strong></span>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-sm btn-outline-danger fw-semibold bg-white" data-bs-toggle="modal" data-bs-target="#billingInfoModal">
                        <i class="bi bi-bank me-1"></i> Info Rekening
                    </button>
                    <a href="{{ $bbWaConfirm }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-danger fw-semibold">
                        <i class="bi bi-whatsapp me-1"></i> Kirim Bukti Bayar
                    </a>
                </div>
            </div>
        @elseif($bbStage['stage'] === 'restricted')
            {{-- Stage 3: H+4 s/d H+7 Soft-Lock --}}
            <div class="alert border-0 shadow-sm rounded-3 py-3 px-3 mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2 text-white" style="background: linear-gradient(135deg, #991B1B 0%, #7F1D1D 100%);">
                <div class="d-flex align-items-center gap-2 small">
                    <i class="bi bi-lock-fill fs-4 text-warning"></i>
                    <div>
                        <div class="fw-bold">Fitur Pembuatan QR & Kontrol Perangkat Dikunci Sementara (H+{{ $bbStage['overdue_days'] }})</div>
                        <div class="opacity-90">
                            Tagihan tertunggak: <strong>{{ $bbRincian }}</strong> (jatuh tempo {{ $bbDueFormatted }}).
                            <strong>HP nasabah Anda tetap aman terproteksi.</strong> Selesaikan pembayaran dalam {{ $bbStage['days_to_suspend'] }} hari sebelum akses dashboard ditangguhkan penuh.
                        </div>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-sm btn-light fw-semibold text-dark" data-bs-toggle="modal" data-bs-target="#billingInfoModal">
                        <i class="bi bi-bank me-1"></i> Rekening / QRIS
                    </button>
                    <a href="{{ $bbWaConfirm }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-warning fw-bold text-dark">
                        <i class="bi bi-whatsapp me-1"></i> Konfirmasi Pembayaran
                    </a>
                </div>
            </div>
        @endif

        {{-- Payment Info & Grace Period Reminder Modal --}}
        <div class="modal fade" id="billingInfoModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                    <div class="modal-header {{ $bbStage['stage'] === 'reminder' ? 'bg-warning bg-opacity-15' : 'bg-danger text-white' }} border-0 py-3 px-4">
                        <h6 class="modal-title fw-bold d-flex align-items-center gap-2">
                            <i class="bi bi-receipt-cutoff"></i>
                            <span>Rincian Tagihan Langganan — {{ $bbBranch->name }}</span>
                        </h6>
                        <button type="button" class="btn-close {{ $bbStage['stage'] === 'reminder' ? '' : 'btn-close-white' }}" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="p-3 bg-light rounded-3 border mb-3">
                            <div class="d-flex justify-content-between small text-secondary mb-1">
                                <span>Kode Cabang</span>
                                <span class="font-mono fw-bold text-dark">{{ $bbBranch->code }}</span>
                            </div>
                            <div class="d-flex justify-content-between small text-secondary mb-1">
                                <span>Jatuh Tempo</span>
                                <span class="fw-bold text-dark">{{ $bbDueFormatted }}</span>
                            </div>
                            <div class="d-flex justify-content-between small text-secondary mb-1">
                                <span>Perangkat Aktif Tertagih</span>
                                <span class="fw-bold text-dark">{{ $bbBill['devices_count'] }} Perangkat</span>
                            </div>
                            <div class="d-flex justify-content-between small text-secondary mb-2">
                                <span>Tarif {{ $bbBill['type'] === 'flat' ? 'Bulanan Flat' : 'per Perangkat' }}</span>
                                <span class="font-mono text-dark">{{ $bbBill['formatted_unit'] }}</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center border-top pt-2 mt-2">
                                <span class="fw-bold text-dark">Total Tagihan</span>
                                <span class="fs-5 fw-bold text-teal font-mono">{{ $bbBill['formatted_total'] }}</span>
                            </div>
                        </div>

                        <div class="p-3 rounded-3 border mb-3" style="background-color: #F0FDFA; border-color: #99F6E4 !important;">
                            <div class="small fw-bold text-dark mb-1"><i class="bi bi-bank text-teal me-1"></i> Informasi Pembayaran</div>
                            <div class="small text-secondary" style="white-space: pre-line;">{{ $bbCfg['payment_info'] }}</div>
                        </div>

                        <div class="small text-muted">
                            <i class="bi bi-shield-check text-success me-1"></i>
                            Seluruh perangkat nasabah Anda tetap aman terproteksi selama proses pembayaran. Setelah bukti transfer dikonfirmasi, masa aktif otomatis diperpanjang +30 hari.
                        </div>
                    </div>
                    <div class="modal-footer bg-light border-top py-2 px-4">
                        <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Tutup</button>
                        <a href="{{ $bbWaConfirm }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-success fw-semibold">
                            <i class="bi bi-whatsapp me-1"></i> Kirim Bukti Transfer via WhatsApp
                        </a>
                    </div>
                </div>
            </div>
        </div>

        @if($bbStage['stage'] === 'grace')
            @push('scripts')
            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    try {
                        var modalKey = 'amanin_grace_modal_{{ $bbBranch->id }}_{{ $bbStage["overdue_days"] }}';
                        if (!sessionStorage.getItem(modalKey)) {
                            var el = document.getElementById('billingInfoModal');
                            if (el && typeof bootstrap !== 'undefined') {
                                new bootstrap.Modal(el).show();
                                sessionStorage.setItem(modalKey, '1');
                            }
                        }
                    } catch (e) {}
                });
            </script>
            @endpush
        @endif
    @endif
@endif
