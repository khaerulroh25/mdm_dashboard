@extends('layouts.app')

@section('title', 'Ganti Password')
@section('page_title', 'Pengaturan Akun & Password')

@section('content')
<div class="row g-4">
    <!-- Left: Change Password Form -->
    <div class="col-12 col-lg-7">
        <div class="card card-mdm border-0 overflow-hidden">
            <div class="card-header bg-white py-3 px-4 border-bottom">
                <h6 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2">
                    <i class="bi bi-key-fill text-teal"></i>
                    <span>Ubah Password Akun</span>
                </h6>
                <span class="text-secondary small">Pastikan password baru kuat dan mudah Anda ingat untuk menjaga keamanan akses dashboard</span>
            </div>

            <form action="{{ route('account.password.update') }}" method="POST" class="card-body p-4">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label for="current_password" class="form-label small fw-semibold text-secondary">
                        Password Saat Ini <span class="text-danger">*</span>
                    </label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-secondary"><i class="bi bi-lock"></i></span>
                        <input type="password" name="current_password" id="current_password"
                            class="form-control @error('current_password') is-invalid @enderror"
                            placeholder="Masukkan password Anda saat ini" required autocomplete="current-password">
                        <button type="button" class="btn btn-outline-secondary toggle-pwd" data-target="current_password" title="Tampilkan/Sembunyikan">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                    @error('current_password')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label small fw-semibold text-secondary">
                        Password Baru <span class="text-danger">*</span>
                    </label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-secondary"><i class="bi bi-shield-lock"></i></span>
                        <input type="password" name="password" id="password"
                            class="form-control @error('password') is-invalid @enderror"
                            placeholder="Minimal 6 karakter" minlength="6" required autocomplete="new-password">
                        <button type="button" class="btn btn-outline-secondary toggle-pwd" data-target="password" title="Tampilkan/Sembunyikan">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                    @error('password')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-4">
                    <label for="password_confirmation" class="form-label small fw-semibold text-secondary">
                        Konfirmasi Password Baru <span class="text-danger">*</span>
                    </label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-secondary"><i class="bi bi-shield-check"></i></span>
                        <input type="password" name="password_confirmation" id="password_confirmation"
                            class="form-control"
                            placeholder="Ketik ulang password baru" minlength="6" required autocomplete="new-password">
                        <button type="button" class="btn btn-outline-secondary toggle-pwd" data-target="password_confirmation" title="Tampilkan/Sembunyikan">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 border-top pt-3">
                    <a href="{{ route('dashboard') }}" class="btn btn-sm btn-outline-secondary px-3">Batal</a>
                    <button type="submit" class="btn btn-sm btn-primary px-4 fw-semibold d-inline-flex align-items-center gap-2">
                        <i class="bi bi-check-circle"></i>
                        <span>Simpan Password Baru</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Right: Account Summary -->
    <div class="col-12 col-lg-5">
        <div class="card card-mdm border-0 overflow-hidden">
            <div class="card-header bg-white py-3 px-4 border-bottom">
                <h6 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2">
                    <i class="bi bi-person-badge-fill text-teal"></i>
                    <span>Informasi Akun Anda</span>
                </h6>
            </div>
            <div class="card-body p-4">
                <div class="p-3 bg-light rounded-3 border mb-3">
                    <div class="d-flex justify-content-between small py-1 border-bottom">
                        <span class="text-secondary">Nama Lengkap</span>
                        <span class="fw-semibold text-dark">{{ $user->name }}</span>
                    </div>
                    <div class="d-flex justify-content-between small py-1 border-bottom">
                        <span class="text-secondary">Username</span>
                        <span class="font-mono fw-semibold text-teal">{{ $user->username }}</span>
                    </div>
                    <div class="d-flex justify-content-between small py-1 border-bottom">
                        <span class="text-secondary">Email</span>
                        <span class="text-dark">{{ $user->email ?: '-' }}</span>
                    </div>
                    <div class="d-flex justify-content-between small py-1 border-bottom">
                        <span class="text-secondary">Peran (Role)</span>
                        <span class="badge bg-teal-subtle text-teal border border-teal-subtle">{{ ucfirst($user->role) }}</span>
                    </div>
                    <div class="d-flex justify-content-between small pt-1">
                        <span class="text-secondary">Cabang</span>
                        <span class="fw-semibold text-dark">{{ $user->branch ? "{$user->branch->name} ({$user->branch->code})" : 'Pusat / Semua Cabang' }}</span>
                    </div>
                </div>

                <div class="alert alert-light border rounded-3 small text-secondary mb-0">
                    <i class="bi bi-info-circle-fill text-teal me-1"></i>
                    Perubahan password tercatat di sistem keamanan dan langsung aktif untuk sesi login berikutnya.
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.toggle-pwd').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = document.getElementById(this.getAttribute('data-target'));
            var icon = this.querySelector('i');
            if (!input) return;
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('bi-eye');
                icon.classList.add('bi-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('bi-eye-slash');
                icon.classList.add('bi-eye');
            }
        });
    });
});
</script>
@endpush
@endsection
