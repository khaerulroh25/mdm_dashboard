<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Akses Dashboard Ditangguhkan | KitaPantau MDM</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/theme-tosca.css') }}">
    <style>
        body {
            background: linear-gradient(135deg, #0F172A 0%, #1E293B 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }
        .suspend-card {
            width: 100%;
            max-width: 540px;
            background: #FFFFFF;
            border-radius: 18px;
            box-shadow: 0 25px 35px -5px rgba(0, 0, 0, 0.35);
            overflow: hidden;
        }
    </style>
</head>
<body>
    <div class="suspend-card">
        <div class="p-4 text-white text-center" style="background: linear-gradient(135deg, #991B1B 0%, #7F1D1D 100%);">
            <div class="mb-2">
                <i class="bi bi-shield-lock-fill fs-1 text-warning"></i>
            </div>
            <h5 class="fw-bold mb-1">Akses Dashboard Ditangguhkan Sementara</h5>
            <p class="small mb-0 opacity-90">
                Tagihan langganan cabang <strong>{{ $branch->name }} ({{ $branch->code }})</strong> melewati jatuh tempo (H+{{ $billingStage['overdue_days'] }}).
            </p>
        </div>

        <div class="p-4">
            <div class="p-3 bg-light rounded-3 border mb-3">
                <div class="d-flex justify-content-between small text-secondary mb-1">
                    <span>Jatuh Tempo</span>
                    <span class="fw-bold text-danger">{{ $billingStage['due_date']?->timezone('Asia/Jakarta')->format('d M Y') }}</span>
                </div>
                <div class="d-flex justify-content-between small text-secondary mb-1">
                    <span>Perangkat Aktif Tertagih</span>
                    <span class="fw-bold text-dark">{{ $bill['devices_count'] }} Perangkat</span>
                </div>
                <div class="d-flex justify-content-between small text-secondary mb-2">
                    <span>Tarif {{ $bill['type'] === 'flat' ? 'Bulanan Flat' : 'per Perangkat Aktif' }}</span>
                    <span class="font-mono text-dark">{{ $bill['formatted_unit'] }}</span>
                </div>
                <div class="d-flex justify-content-between align-items-center border-top pt-2 mt-2">
                    <span class="fw-bold text-dark">Total Tagihan</span>
                    <span class="fs-4 fw-bold text-danger font-mono">{{ $bill['formatted_total'] }}</span>
                </div>
            </div>

            <div class="p-3 rounded-3 border mb-3" style="background-color: #F0FDFA; border-color: #99F6E4 !important;">
                <div class="small fw-bold text-dark mb-1"><i class="bi bi-bank text-teal me-1"></i> Informasi Pembayaran</div>
                <div class="small text-secondary" style="white-space: pre-line;">{{ $billingConfig['payment_info'] }}</div>
            </div>

            <div class="alert alert-success border-0 rounded-3 small py-2 px-3 mb-4">
                <i class="bi bi-check-circle-fill me-1"></i>
                <strong>Perangkat nasabah Anda tetap aman:</strong> Seluruh HP cicilan yang sudah terdaftar tetap terproteksi di sistem KitaPantau dan tidak dilepas. Setelah pembayaran dikonfirmasi, dashboard langsung terbuka otomatis.
            </div>

            <div class="d-grid gap-2">
                <a href="{{ $waConfirmUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-success fw-semibold py-2 d-flex align-items-center justify-content-center gap-2">
                    <i class="bi bi-whatsapp fs-5"></i>
                    <span>Kirim Bukti Pembayaran via WhatsApp</span>
                </a>
                <form method="POST" action="{{ route('logout') }}" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-outline-secondary btn-sm w-100 py-2">
                        <i class="bi bi-box-arrow-right me-1"></i> Keluar (Logout)
                    </button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
