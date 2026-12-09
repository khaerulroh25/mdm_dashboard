<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Coba Gratis | Amanin - Device Management Platform</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/theme-tosca.css') }}">

    <style>
        body {
            background: linear-gradient(135deg, #07182d 0%, #0f2944 55%, #0c3547 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }
        .register-card {
            width: 100%;
            max-width: 560px;
            background: #FFFFFF;
            border-radius: 18px;
            box-shadow: 0 25px 35px -5px rgba(0, 0, 0, 0.35);
            padding: 2.25rem;
        }
        .trial-pill {
            background: #ECFDF5;
            color: #065F46;
            border: 1px solid #A7F3D0;
            font-size: 12px;
        }
    </style>
</head>
<body>
    <div class="register-card">
        <div class="text-center mb-3">
            <a href="https://amanin.cloud" class="d-inline-block mb-2">
                <img src="{{ asset('images/logo-amanin-transparent.png') }}" alt="Amanin - Device Management Platform" class="img-fluid" style="max-height: 54px; object-fit: contain;">
            </a>
            <h5 class="fw-bold text-dark mb-1">Mulai Coba Gratis Amanin MDM</h5>
            <div class="d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill trial-pill fw-semibold mt-1">
                <i class="bi bi-gift-fill text-success"></i>
                <span>Gratis {{ $trialConfig['duration_days'] }} Hari • Kuota {{ $trialConfig['max_devices'] }} Perangkat • Tanpa Kartu Kredit</span>
            </div>
        </div>

        @if(session('error'))
        <div class="alert alert-danger d-flex align-items-center gap-2 small py-2 px-3 border-0 rounded-3 mb-3" style="background-color: #FFE4E6; color: #9F1239;">
            <i class="bi bi-exclamation-circle-fill fs-6 text-danger"></i>
            <div>{{ session('error') }}</div>
        </div>
        @endif

        @if(!$trialConfig['enabled'])
        <div class="alert alert-warning rounded-3 border-0 small p-3 mb-3">
            <div class="fw-bold mb-1"><i class="bi bi-info-circle-fill me-1"></i> Pendaftaran Mandiri Ditutup Sementara</div>
            <p class="mb-2">Silakan hubungi tim Amanin melalui WhatsApp untuk aktivasi akun Coba Gratis Anda.</p>
            <a href="https://wa.me/{{ $trialConfig['whatsapp'] }}?text={{ rawurlencode('Halo Tim Amanin, saya ingin mengaktifkan akun Coba Gratis Amanin MDM.') }}" target="_blank" class="btn btn-sm btn-success fw-semibold">
                <i class="bi bi-whatsapp me-1"></i> Hubungi via WhatsApp
            </a>
        </div>
        @else
        <form method="POST" action="{{ route('register.action') }}">
            @csrf
            <!-- Honeypot field -->
            <div style="display:none;" aria-hidden="true">
                <input type="text" name="website" tabindex="-1" autocomplete="off">
            </div>

            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <label for="name" class="form-label small fw-semibold text-secondary">Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name') }}" placeholder="Contoh: Budi Santoso" required autofocus>
                    @error('name')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 col-md-6">
                    <label for="business_name" class="form-label small fw-semibold text-secondary">Nama Toko / Perusahaan <span class="text-danger">*</span></label>
                    <input type="text" class="form-control @error('business_name') is-invalid @enderror" id="business_name" name="business_name" value="{{ old('business_name') }}" placeholder="Contoh: Berkah Cell Karawang" required>
                    @error('business_name')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 col-md-6">
                    <label for="phone" class="form-label small fw-semibold text-secondary">Nomor WhatsApp Aktif <span class="text-danger">*</span></label>
                    <input type="text" class="form-control @error('phone') is-invalid @enderror" id="phone" name="phone" value="{{ old('phone') }}" placeholder="Contoh: 081234567890" required>
                    @error('phone')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 col-md-6">
                    <label for="email" class="form-label small fw-semibold text-secondary">Email <span class="text-danger">*</span></label>
                    <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email') }}" placeholder="nama@usaha.com" required>
                    @error('email')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12">
                    <label for="username" class="form-label small fw-semibold text-secondary">Username Login <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0 text-secondary"><i class="bi bi-person"></i></span>
                        <input type="text" class="form-control border-start-0 ps-0 @error('username') is-invalid @enderror" id="username" name="username" value="{{ old('username') }}" placeholder="Huruf & angka tanpa spasi, misal: berkahcell" required>
                    </div>
                    @error('username')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 col-md-6">
                    <label for="password" class="form-label small fw-semibold text-secondary">Password <span class="text-danger">*</span></label>
                    <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" placeholder="Min. 6 karakter" required>
                    @error('password')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 col-md-6">
                    <label for="password_confirmation" class="form-label small fw-semibold text-secondary">Ulangi Password <span class="text-danger">*</span></label>
                    <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" placeholder="Ketik ulang password" required>
                </div>
            </div>

            <div class="alert alert-light border rounded-3 p-2 px-3 mt-3 mb-3 text-secondary" style="font-size: 11.5px;">
                <i class="bi bi-shield-check text-teal me-1"></i>
                Gunakan <strong>HP tes</strong> untuk mencoba Enrollment QR. Setelah selesai uji coba, Anda dapat menekan tombol <strong>Lepaskan Perangkat (Lunas)</strong> kapan saja dari dashboard.
            </div>

            <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold d-flex align-items-center justify-content-center gap-2">
                <i class="bi bi-rocket-takeoff-fill"></i>
                <span>Buat Akun & Mulai Coba Gratis</span>
            </button>
        </form>
        @endif

        <div class="text-center mt-3 pt-3 border-top small text-secondary">
            Sudah punya akun?
            <a href="{{ route('login') }}" class="text-teal fw-semibold text-decoration-none">Masuk ke Dashboard</a>
            <span class="mx-1">•</span>
            <a href="https://amanin.cloud" class="text-secondary text-decoration-none">Kembali ke Beranda</a>
        </div>
    </div>
</body>
</html>
