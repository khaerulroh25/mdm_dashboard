@extends('layouts.app')

@section('title', 'Policies Management')
@section('page_title', 'Kebijakan Keamanan (Policies)')

@section('content')
<div class="card card-mdm border-0 overflow-hidden mb-4">
    <div class="card-header bg-white py-3 px-4 d-flex align-items-center justify-content-between border-bottom">
        <div>
            <h5 class="fw-bold mb-0 text-dark">Daftar Kebijakan Enterprise</h5>
            <span class="text-secondary small">Kelola aturan pembatasan perangkat, kontrol sistem, dan aplikasi terpasang</span>
        </div>
        @if(auth()->user()->hasPermission('policies.manage'))
        <div>
            <a href="{{ route('policies.create') }}" class="btn btn-sm btn-primary d-flex align-items-center gap-1">
                <i class="bi bi-plus-circle"></i>
                <span>Buat Policy Baru</span>
            </a>
        </div>
        @endif
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-tosca">
                <tr>
                    <th scope="col" class="ps-4">Nama Kebijakan</th>
                    <th scope="col">Kode Kebijakan</th>
                    <th scope="col">Perangkat Terhubung</th>
                    <th scope="col">Status Pembatasan</th>
                    <th scope="col">Akses Toko Aplikasi</th>
                    <th scope="col">Mode Lokasi (GPS)</th>
                    <th scope="col" class="text-end pe-4">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($policies as $policy)
                <tr>
                    <td class="ps-4">
                        <div class="fw-bold text-dark">{{ $policy->name }}</div>
                        <span class="text-secondary small">{{ $policy->description ?? 'Tidak ada deskripsi' }}</span>
                    </td>
                    <td>
                        <span class="badge-policy font-mono">
                            <i class="bi bi-shield me-1 text-teal"></i>
                            {{ $policy->policy_id }}
                        </span>
                    </td>
                    <td>
                        <span class="badge bg-light text-dark border">
                            <i class="bi bi-phone me-1"></i> {{ $policy->devices_count }} Perangkat
                        </span>
                    </td>
                    <td>
                        <div class="d-flex flex-wrap gap-1">
                            @if($policy->camera_disabled)
                                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle small" title="Kamera Dinonaktifkan">
                                    <i class="bi bi-camera-video-off"></i> Kamera Mati
                                </span>
                            @endif
                            @if($policy->factory_reset_disabled)
                                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle small" title="Reset Pabrik Dicegah">
                                    <i class="bi bi-shield-slash"></i> Cegah Reset
                                </span>
                            @endif
                            @if($policy->usb_debugging_disabled)
                                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle small" title="Opsi Pengembang & Sambungan Komputer Dikunci">
                                    <i class="bi bi-usb-symbol"></i> Kunci Pengembang
                                </span>
                            @endif
                            @if($policy->usb_file_transfer_disabled)
                                <span class="badge bg-warning bg-opacity-10 text-warning border border-warning-subtle small" title="Transfer Data Kabel Diblokir (Hanya Mengisi Daya)">
                                    <i class="bi bi-usb-plug"></i> Hanya Cas
                                </span>
                            @endif
                            @if($policy->wifi_config_disabled)
                                <span class="badge bg-warning bg-opacity-10 text-warning border border-warning-subtle small" title="Pengaturan Sambungan Wi-Fi Dikunci">
                                    <i class="bi bi-wifi-off"></i> Kunci Wi-Fi
                                </span>
                            @endif
                            @if($policy->mobile_networks_config_disabled)
                                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary-subtle small" title="Pengaturan Data Seluler Dikunci (Anti-Matikan Data)">
                                    <i class="bi bi-broadcast-pin"></i> Kunci Data
                                </span>
                            @endif
                            @if($policy->airplane_mode_disabled)
                                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary-subtle small" title="Mode Pesawat Dinonaktifkan">
                                    <i class="bi bi-airplane-fill"></i> Gembok Pesawat
                                </span>
                            @endif
                            @if($policy->allow_untrusted_apps)
                                <span class="badge bg-success bg-opacity-10 text-success border border-success-subtle small" title="Pemasangan Aplikasi Luar Diizinkan">
                                    <i class="bi bi-file-earmark-arrow-down"></i> Aplikasi Luar
                                </span>
                            @endif
                            @if($policy->kiosk_status_bar_disabled || $policy->kiosk_settings_blocked)
                                <span class="badge bg-danger text-white small" title="Penguncian Layar Ketat Aktif">
                                    <i class="bi bi-lock-fill"></i> Kiosk Ketat
                                </span>
                            @endif
                            @if(!$policy->camera_disabled && !$policy->factory_reset_disabled && !$policy->wifi_config_disabled && !$policy->allow_untrusted_apps && !$policy->kiosk_status_bar_disabled)
                                <span class="badge bg-light text-secondary border small">Standar</span>
                            @endif
                        </div>
                    </td>
                    <td>
                        @if(($policy->play_store_mode ?? 'WHITELIST') === 'BLACKLIST')
                            <span class="badge bg-success bg-opacity-10 text-success border border-success-subtle small" title="Semua Aplikasi Publik Dapat Diunduh Bebas">
                                <i class="bi bi-google-play me-1"></i> Terbuka Penuh
                            </span>
                        @else
                            <span class="badge bg-secondary bg-opacity-10 text-secondary border small" title="Hanya Aplikasi Tertentu yang Diizinkan">
                                <i class="bi bi-shield-lock me-1"></i> Khusus Pilihan
                            </span>
                        @endif
                    </td>
                    <td>
                        @if($policy->location_mode === 'LOCATION_ENFORCED')
                            <span class="badge badge-compliant" title="GPS dipaksa aktif & dikunci agar tidak bisa dimatikan pengguna">
                                <i class="bi bi-geo-alt-fill"></i> GPS TERKUNCI AKTIF
                            </span>
                        @elseif($policy->location_mode === 'HIGH_ACCURACY')
                            <span class="badge badge-compliant"><i class="bi bi-geo-alt-fill"></i> HIGH ACCURACY</span>
                        @elseif($policy->location_mode === 'LOCATION_USER_CHOICE')
                            <span class="badge bg-light text-secondary border">Pilihan Pengguna</span>
                        @elseif($policy->location_mode)
                            <span class="badge bg-light text-secondary border">{{ $policy->location_mode }}</span>
                        @else
                            <span class="text-muted small">Default User</span>
                        @endif
                    </td>
                    <td class="text-end pe-4">
                        @if(auth()->user()->hasPermission('policies.manage'))
                        <div class="d-flex justify-content-end gap-1">
                            <a href="{{ route('policies.edit', $policy->id) }}" class="btn btn-sm btn-outline-teal" title="Konfigurasi & Kelola Aplikasi">
                                <i class="bi bi-gear-fill"></i> Konfigurasi
                            </a>
                            <form action="{{ route('policies.destroy', $policy->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus policy {{ $policy->name }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus Policy" {{ $policy->devices_count > 0 ? 'disabled' : '' }}>
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </div>
                        @else
                        <span class="badge bg-light text-secondary border small">Read-Only</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="text-center py-5 text-secondary">
                        <i class="bi bi-shield-x text-muted fs-1 d-block mb-2"></i>
                        Belum ada policy yang dibuat.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
