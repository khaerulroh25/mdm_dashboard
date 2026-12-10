@extends('layouts.app')

@section('title', 'Detail Perangkat: ' . $device->human_model_name)
@section('page_title', 'Detail & Kontrol Perangkat')

@section('content')
<!-- Back Button & Header -->
<div class="d-flex align-items-center justify-content-between mb-4">
    <div class="d-flex align-items-center gap-2">
        <a href="{{ route('devices.index') }}" class="btn btn-outline-secondary btn-sm" title="Kembali ke Daftar">
            <i class="bi bi-arrow-left"></i>
        </a>
        <div>
            <h4 class="fw-bold mb-0 text-dark">{{ $device->human_model_name }}</h4>
            <span class="font-mono text-muted small">{{ $device->device_id }}</span>
        </div>
    </div>
    <div>
        @if($device->state === 'ACTIVE')
            <span class="badge badge-compliant fs-6">
                <i class="bi bi-check-circle-fill me-1"></i> ACTIVE
            </span>
        @elseif($device->state === 'DELETED')
            <span class="badge bg-secondary fs-6">
                <i class="bi bi-archive-fill me-1"></i> DI-UNENROLL (DELETED)
            </span>
        @else
            <span class="badge badge-warning-custom fs-6">
                <i class="bi bi-exclamation-circle me-1"></i> {{ $device->state }}
            </span>
        @endif
    </div>
</div>

@if($device->state === 'DELETED')
<!-- Notice for Unenrolled Device -->
<div class="card card-mdm border-0 p-3 mb-4 bg-light">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div class="d-flex align-items-center gap-3">
            <div class="rounded-circle bg-secondary bg-opacity-10 p-2 text-secondary">
                <i class="bi bi-archive-fill fs-4"></i>
            </div>
            <div>
                <h6 class="fw-bold mb-0 text-dark">Perangkat Telah Di-unenroll / Dihapus</h6>
                <span class="text-secondary small">Perangkat ini sudah tidak aktif di Google Cloud AMAPI. Seluruh perintah remote dinonaktifkan. Data ini disimpan sebagai arsip histori.</span>
            </div>
        </div>
        @if(auth()->user()->hasPermission('devices.delete'))
        <form action="{{ route('devices.destroy-permanent', $device->id) }}" method="POST" onsubmit="return confirm('PERINGATAN: Apakah Anda yakin ingin menghapus data perangkat ini secara permanen dari database?')">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-sm btn-outline-danger d-flex align-items-center gap-1">
                <i class="bi bi-trash"></i> Hapus Permanen dari Database
            </button>
        </form>
        @endif
    </div>
</div>
@elseif(auth()->user()->hasPermission(['devices.command', 'devices.delete']) || $device->policy_id === 'Lunas')
<!-- Remote Command Quick Action Toolbar -->
<div class="card card-mdm border-0 p-3 mb-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div class="d-flex align-items-center gap-2">
            @if($device->policy_id === 'Lunas')
                <span class="badge bg-success d-inline-flex align-items-center gap-2 font-mono shadow-sm" style="height: 38px; font-size: 13px; padding: 0 14px; border-radius: 8px; letter-spacing: 0.3px;">
                    <i class="bi bi-patch-check-fill fs-6"></i> STATUS: LUNAS / BEBAS KONTROL
                </span>
            @elseif($device->policy_id === 'Gagal_bayar')
                <span class="badge bg-danger d-inline-flex align-items-center gap-2 font-mono shadow-sm" style="height: 38px; font-size: 13px; padding: 0 14px; border-radius: 8px; letter-spacing: 0.3px;">
                    <i class="bi bi-lock-fill fs-6"></i> STATUS: TERKUNCI (GAGAL BAYAR)
                </span>
            @else
                <span class="badge bg-teal text-white d-inline-flex align-items-center gap-2 font-mono shadow-sm" style="height: 38px; font-size: 13px; padding: 0 14px; border-radius: 8px; letter-spacing: 0.3px;">
                    <i class="bi bi-shield-check fs-6"></i> STATUS: AKTIF (MODE KIOSK)
                </span>
            @endif
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            @if($device->policy_id === 'Lunas' && auth()->user()->hasPermission('devices.release'))
            <!-- Tombol Kembalikan ke Status Cicilan -->
            <button type="button" class="btn btn-teal d-inline-flex align-items-center gap-2 shadow-sm" style="height: 38px; font-size: 13px; padding: 0 16px; border-radius: 8px; font-weight: 500;" data-bs-toggle="modal" data-bs-target="#restoreInstallmentModal">
                <i class="bi bi-arrow-repeat fs-6"></i>
                <span>Kembalikan ke Status Cicilan</span>
            </button>
            @endif

            @if($device->policy_id !== 'Lunas' && auth()->user()->hasPermission('devices.release'))
            <!-- Tombol Lepaskan Perangkat (Lunas) -->
            <button type="button" class="btn btn-success d-inline-flex align-items-center gap-2 shadow-sm" style="height: 38px; font-size: 13px; padding: 0 16px; border-radius: 8px; font-weight: 500;" data-bs-toggle="modal" data-bs-target="#releaseLunasModal">
                <i class="bi bi-patch-check-fill fs-6"></i>
                <span>Lepaskan Perangkat (Lunas)</span>
            </button>
            @endif

            @if(auth()->user()->hasPermission('devices.command'))
                @if($device->policy_id !== 'Lunas')
                    @if($device->policy_id === 'Gagal_bayar')
                    <!-- Tombol Buka Kunci Perangkat (Kembali ke Mode_kiosk) -->
                    <button type="button" class="btn btn-warning text-dark fw-semibold d-inline-flex align-items-center gap-2 shadow-sm" style="height: 38px; font-size: 13px; padding: 0 16px; border-radius: 8px;" data-bs-toggle="modal" data-bs-target="#unlockDeviceModal">
                        <i class="bi bi-unlock-fill fs-6"></i>
                        <span>Buka Kunci Perangkat</span>
                    </button>
                    @else
                    <!-- Tombol Kunci Perangkat (Ubah ke Gagal_bayar) -->
                    <button type="button" class="btn btn-danger d-inline-flex align-items-center gap-2 shadow-sm" style="height: 38px; font-size: 13px; padding: 0 16px; border-radius: 8px; font-weight: 500;" data-bs-toggle="modal" data-bs-target="#lockDeviceModal">
                        <i class="bi bi-lock-fill fs-6"></i>
                        <span>Kunci Perangkat</span>
                    </button>
                    @endif
                @endif

                <!-- Reboot -->
                <form action="{{ route('devices.command', $device->id) }}" method="POST" class="d-inline-flex align-items-center m-0">
                    @csrf
                    <input type="hidden" name="command_type" value="REBOOT">
                    <button type="submit" class="btn btn-outline-secondary d-inline-flex align-items-center gap-2 shadow-sm" style="height: 38px; font-size: 13px; padding: 0 14px; border-radius: 8px; font-weight: 500;" onclick="return confirm('Yakin ingin mereboot perangkat ini secara remote?')">
                        <i class="bi bi-arrow-clockwise fs-6"></i>
                        <span>Reboot</span>
                    </button>
                </form>

                <!-- Reset PIN Modal Trigger -->
                <button type="button" class="btn btn-outline-secondary d-inline-flex align-items-center gap-2 shadow-sm" style="height: 38px; font-size: 13px; padding: 0 14px; border-radius: 8px; font-weight: 500;" data-bs-toggle="modal" data-bs-target="#resetPinModal">
                    <i class="bi bi-key fs-6"></i>
                    <span>Reset PIN</span>
                </button>
            @endif

            <!-- Unenroll Modal Trigger (Superadmin Only) -->
            @if(auth()->user()->isAdmin())
            <button type="button" class="btn btn-outline-danger d-inline-flex align-items-center gap-2 shadow-sm" style="height: 38px; font-size: 13px; padding: 0 14px; border-radius: 8px; font-weight: 500;" data-bs-toggle="modal" data-bs-target="#unenrollModal">
                <i class="bi bi-trash3 fs-6"></i>
                <span>Unenroll</span>
            </button>
            @endif
        </div>
    </div>
</div>
@endif

<div class="row g-4 mb-4">
    <!-- Left Column: Hardware & System Specs -->
    <div class="col-12 col-lg-6">
        <div class="card card-mdm border-0 h-100">
            <div class="card-header bg-white py-3 px-4 border-bottom">
                <h6 class="fw-bold mb-0 text-dark">
                    <i class="bi bi-cpu text-teal me-2"></i>Spesifikasi Hardware & Sistem
                </h6>
            </div>
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table class="table table-sm table-borderless mb-0">
                        <tbody>
                            <tr>
                                <th class="text-secondary fw-normal w-40">Nama Komersial</th>
                                <td class="fw-bold text-dark fs-6">
                                    <div class="d-flex align-items-center justify-content-between">
                                        <span>{{ $device->human_model_name }}</span>
                                        @if(auth()->user()->hasPermission('devices.edit'))
                                        <button type="button" class="btn btn-sm btn-outline-teal py-0 px-2" data-bs-toggle="modal" data-bs-target="#editModelNameModal" title="Ubah Nama Komersial">
                                            <i class="bi bi-pencil me-1"></i> Edit
                                        </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <th class="text-secondary fw-normal">Kode Model Pabrik</th>
                                <td><span class="font-mono text-dark">{{ $device->hardware_model ?? '-' }}</span></td>
                            </tr>
                            <tr>
                                <th class="text-secondary fw-normal">Pabrikan / Brand</th>
                                <td class="text-dark">{{ ucfirst($device->manufacturer ?? $device->brand ?? '-') }}</td>
                            </tr>
                            <tr>
                                <th class="text-secondary fw-normal">Nomor Seri (Serial)</th>
                                <td><span class="device-serial text-dark fw-bold">{{ $device->serial_number ?? '-' }}</span></td>
                            </tr>
                            <tr>
                                <th class="text-secondary fw-normal">Nomor IMEI</th>
                                <td>
                                    @if($device->imei)
                                        <span class="device-imei text-dark fw-bold">{{ $device->imei }}</span>
                                    @elseif($device->is_work_profile)
                                        <span class="badge bg-warning bg-opacity-10 text-warning border border-warning-subtle font-mono">
                                            <i class="bi bi-shield-lock me-1"></i>Dibatasi Google (Mode Work Profile)
                                        </span>
                                    @else
                                        <span class="text-muted small fst-italic">
                                            <i class="bi bi-clock-history me-1"></i>Menunggu sinkronisasi telemetri AMAPI
                                        </span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th class="text-secondary fw-normal">Kartu SIM Terpasang</th>
                                <td>
                                    @php $simCards = $device->sim_cards; @endphp
                                    @if(!empty($simCards))
                                        <div class="d-flex flex-column gap-2">
                                            @foreach($simCards as $sim)
                                                <div class="p-2 bg-light rounded-2 border d-flex align-items-center justify-content-between flex-wrap gap-2">
                                                    <div>
                                                        <div class="d-flex align-items-center gap-2 flex-wrap">
                                                            <span class="badge bg-teal-subtle text-teal border border-teal-subtle font-mono" style="font-size: 10.5px;">
                                                                <i class="bi bi-sim-fill me-1"></i>SIM {{ $sim['slot'] }}
                                                            </span>
                                                            @if($sim['phone_number'])
                                                                <span class="fw-bold text-dark font-mono">{{ $sim['phone_number'] }}</span>
                                                            @else
                                                                <span class="text-secondary small fst-italic">Nomor tidak tersimpan di chip SIM</span>
                                                            @endif
                                                            <span class="badge bg-white text-secondary border small" style="font-size: 10.5px;">
                                                                {{ $sim['carrier_name'] }}
                                                            </span>
                                                        </div>
                                                        @if($sim['icc_id'])
                                                            <div class="text-muted font-mono mt-1" style="font-size: 10.5px;">
                                                                ICCID: {{ $sim['icc_id'] }}
                                                            </div>
                                                        @endif
                                                    </div>
                                                    @if($sim['phone_number'])
                                                        <div class="d-flex align-items-center gap-1">
                                                            <a href="tel:{{ $sim['phone_number'] }}" class="btn btn-sm btn-outline-secondary py-0 px-2" title="Telepon Nomor SIM {{ $sim['slot'] }}">
                                                                <i class="bi bi-telephone-fill"></i>
                                                            </a>
                                                            @if($sim['whatsapp_phone'])
                                                                <a href="https://wa.me/{{ $sim['whatsapp_phone'] }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-success py-0 px-2" title="Chat WhatsApp Nomor SIM {{ $sim['slot'] }}">
                                                                    <i class="bi bi-whatsapp"></i>
                                                                </a>
                                                            @endif
                                                        </div>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    @else
                                        <span class="text-muted small fst-italic">
                                            <i class="bi bi-sim me-1"></i>Belum ada data kartu SIM terdeteksi dari perangkat
                                        </span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th class="text-secondary fw-normal">Jenis Pendaftaran (Mode)</th>
                                <td>
                                    @if($device->is_work_profile)
                                        <span class="badge bg-warning bg-opacity-10 text-warning border border-warning-subtle font-mono">
                                            <i class="bi bi-person-workspace me-1"></i>PROFILE_OWNER (Work Profile / Pribadi)
                                        </span>
                                        <div class="small text-danger mt-1">
                                            <i class="bi bi-info-circle me-1"></i>Google memblokir pembacaan IMEI pada mode Work Profile. Reset & scan saat setup wizard awal untuk beralih ke Fully Managed.
                                        </div>
                                    @else
                                        <span class="badge bg-teal-subtle text-teal border border-teal-subtle font-mono">
                                            <i class="bi bi-building-check me-1"></i>DEVICE_OWNER (Fully Managed / Perusahaan)
                                        </span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th class="text-secondary fw-normal">Kepemilikan (Ownership)</th>
                                <td>
                                    <span class="badge bg-light text-dark border font-mono">
                                        {{ $device->ownership }}
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <th class="text-secondary fw-normal">Versi Android OS</th>
                                <td>
                                    <span class="badge bg-light text-dark border">
                                        <i class="bi bi-android2 text-success me-1"></i>Android {{ $device->android_version ?? 'N/A' }}
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <th class="text-secondary fw-normal">Status Keaktifan</th>
                                <td>
                                    @if($device->is_online)
                                        <span class="badge badge-compliant font-mono">
                                            <i class="bi bi-broadcast me-1"></i>Aktif Online (Terhubung)
                                        </span>
                                    @else
                                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle font-mono">
                                            <i class="bi bi-dash-circle-fill me-1"></i>Offline (Terakhir lapor: {{ $device->last_status_report ? $device->last_status_report->diffForHumans() : 'Belum pernah' }})
                                        </span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th class="text-secondary fw-normal">Status Jaringan & Internet</th>
                                <td>
                                    @php
                                        $netStatus = $device->network_status;
                                    @endphp
                                    @if($netStatus)
                                        <div class="d-flex align-items-center gap-2 flex-wrap">
                                            {{-- Status Internet & Jalur Aktif --}}
                                            @if($netStatus['internet_available'])
                                                <span class="badge bg-success bg-opacity-10 text-success border border-success-subtle font-mono">
                                                    <i class="bi {{ $netStatus['active_network_icon'] }} me-1"></i>Internet Tersedia • {{ $netStatus['active_network_label'] }}
                                                </span>
                                            @else
                                                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle font-mono">
                                                    <i class="bi bi-wifi-off me-1"></i>Tidak Ada Internet ({{ $netStatus['active_network_label'] }})
                                                </span>
                                            @endif

                                            {{-- Status Toggle Wi-Fi --}}
                                            @if($netStatus['wifi_enabled'] !== null)
                                                @if($netStatus['wifi_enabled'])
                                                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary-subtle font-mono"
                                                          title="{{ $netStatus['wifi_rssi'] !== null ? 'Kekuatan Sinyal: ' . $netStatus['wifi_rssi'] . ' dBm (' . $netStatus['wifi_signal_label'] . ')' : 'Wi-Fi Aktif' }}">
                                                        <i class="bi bi-wifi me-1"></i>Wi-Fi: ON
                                                        @if($netStatus['wifi_ssid'])
                                                            ({{ $netStatus['wifi_ssid'] }})
                                                        @endif
                                                        @if($netStatus['wifi_signal_label'])
                                                            • {{ $netStatus['wifi_signal_label'] }}
                                                        @endif
                                                    </span>
                                                @else
                                                    <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary-subtle font-mono">
                                                        <i class="bi bi-wifi-off me-1"></i>Wi-Fi: OFF
                                                    </span>
                                                @endif
                                            @endif

                                            {{-- Status Toggle Data Seluler --}}
                                            @if($netStatus['mobile_data_enabled'] !== null)
                                                @if($netStatus['mobile_data_enabled'])
                                                    <span class="badge bg-teal-subtle text-teal border border-teal-subtle font-mono">
                                                        <i class="bi {{ $netStatus['cellular_signal_level'] !== null ? 'bi-reception-' . max(0, min(4, $netStatus['cellular_signal_level'])) : 'bi-reception-4' }} me-1"></i>Data Seluler: ON
                                                        @if($netStatus['cellular_network_type'])
                                                            ({{ $netStatus['cellular_network_type'] }})
                                                        @endif
                                                    </span>
                                                @else
                                                    <span class="badge bg-warning bg-opacity-15 text-dark border border-warning-subtle font-mono">
                                                        <i class="bi bi-reception-0 me-1"></i>Data Seluler: OFF
                                                    </span>
                                                @endif
                                            @endif

                                            {{-- Indikator Mode Pesawat --}}
                                            @if($netStatus['airplane_mode'] === true)
                                                <span class="badge bg-danger text-white font-mono">
                                                    <i class="bi bi-airplane-fill me-1"></i>Mode Pesawat: ON
                                                </span>
                                            @endif
                                        </div>
                                        @if($netStatus['updated_at'])
                                            <div class="text-muted small mt-1">
                                                <i class="bi bi-clock-history me-1"></i>Status jaringan terakhir:
                                                <span class="fw-semibold text-dark font-mono">{{ $netStatus['updated_at']->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i:s') }} WIB</span>
                                                <span class="text-secondary ms-1">({{ $netStatus['updated_at']->diffForHumans() }})</span>
                                            </div>
                                        @endif
                                    @else
                                        <span class="text-muted small fst-italic">
                                            <i class="bi bi-router me-1"></i>Menunggu data status Wi-Fi & koneksi dari Aplikasi Agen (tersedia pada versi APK terbaru)
                                        </span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th class="text-secondary fw-normal">Status Daya & Baterai</th>
                                <td>
                                    @if($device->battery_level !== null)
                                        <span class="badge {{ $device->battery_badge_class }} font-mono fs-6 py-1 px-3">
                                            <i class="bi {{ $device->battery_icon }} me-1"></i>{{ $device->battery_level }}%
                                        </span>
                                    @else
                                        <span class="text-muted small fst-italic">
                                            <i class="bi bi-battery me-1"></i>Telemetri daya aktif (Menunggu siklus lapor perangkat)
                                        </span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th class="text-secondary fw-normal">Aplikasi Terakhir Dibuka</th>
                                <td>
                                    @php
                                        $lastApp = $device->last_app_usage;
                                    @endphp
                                    @if($lastApp)
                                        <div class="d-flex align-items-center gap-2 flex-wrap">
                                            <span class="badge bg-teal-subtle text-teal border border-teal-subtle px-2.5 py-1 fs-6">
                                                <i class="bi bi-window-sidebar me-1"></i>{{ $lastApp['app_name'] }}
                                            </span>
                                            <span class="font-mono text-muted small">({{ $lastApp['package_name'] }})</span>
                                        </div>
                                        <div class="text-muted small mt-1">
                                            <i class="bi bi-clock-history me-1"></i>Terakhir aktif: <span class="fw-semibold text-dark">{{ $lastApp['last_time'] }}</span>
                                            @if($lastApp['updated_at'])
                                                <span class="text-secondary ms-1">({{ $lastApp['updated_at']->diffForHumans() }})</span>
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-muted small fst-italic">
                                            <i class="bi bi-app-indicator me-1"></i>Menunggu data aktivitas dari Aplikasi Agen (KitaPantau Location Service)
                                        </span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th class="text-secondary fw-normal">Mode Lokasi & GPS</th>
                                <td>
                                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary-subtle font-mono">
                                        <i class="bi bi-geo-alt-fill text-teal me-1"></i>HIGH_ACCURACY (GPS Dikunci Aktif oleh Enterprise)
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <th class="text-secondary fw-normal">Terakhir Lapor Status</th>
                                <td class="text-secondary small">
                                    @if($device->last_status_report)
                                        <span class="fw-semibold text-dark font-mono">{{ $device->last_status_report->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i:s') }} WIB</span>
                                        <span class="text-muted ms-1">({{ $device->last_status_report->diffForHumans() }})</span>
                                    @else
                                        Belum pernah
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th class="text-secondary fw-normal">Waktu Pendaftaran</th>
                                <td class="text-secondary small">
                                    @if($device->enrolled_at)
                                        <span class="font-mono text-dark">{{ $device->enrolled_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i:s') }} WIB</span>
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th class="text-secondary fw-normal">Policy Aktif</th>
                                <td>
                                    <div class="d-flex align-items-center justify-content-between">
                                        @if($device->policy_id === 'Lunas')
                                            <span class="badge bg-success bg-opacity-10 text-success border border-success-subtle font-mono fs-6 py-1 px-3">
                                                <i class="bi bi-patch-check-fill me-2"></i>Lunas (Bebas Kontrol MDM)
                                            </span>
                                        @elseif($device->policy_id === 'Gagal_bayar')
                                            <span class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle font-mono fs-6 py-1 px-3">
                                                <i class="bi bi-lock-fill me-2"></i>Terkunci (Gagal Bayar)
                                            </span>
                                        @else
                                            <span class="badge-policy font-mono fs-6 py-1 px-3">
                                                <i class="bi bi-shield-check me-2 text-teal"></i>
                                                {{ $device->policy ? $device->policy->name : ($device->policy_id ?? 'Mode Kiosk') }}
                                            </span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <th class="text-secondary fw-normal">Cabang Operasional</th>
                                <td>
                                    <div class="d-flex align-items-center justify-content-between">
                                        @if($device->branch)
                                            <span class="badge bg-teal-subtle text-teal border border-teal-subtle fs-6 py-1 px-3">
                                                <i class="bi bi-geo-alt-fill me-1"></i>
                                                {{ $device->branch->name }} ({{ $device->branch->code }})
                                            </span>
                                        @else
                                            <span class="badge bg-light text-secondary border font-mono">
                                                Pusat / Belum Ditempatkan
                                            </span>
                                        @endif

                                        @if(!auth()->user()->isBranchScoped() && auth()->user()->hasPermission(['branches.manage', 'devices.edit']))
                                        <button type="button" class="btn btn-sm btn-outline-teal py-0 px-2" data-bs-toggle="modal" data-bs-target="#transferBranchModal" title="Pindahkan Cabang">
                                            <i class="bi bi-arrow-left-right me-1"></i> Mutasi Cabang
                                        </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Column: Ownership & Member Info -->
    <div class="col-12 col-lg-6">
        <div class="card card-mdm border-0 h-100">
            <div class="card-header bg-white py-3 px-4 d-flex align-items-center justify-content-between border-bottom">
                <h6 class="fw-bold mb-0 text-dark">
                    <i class="bi bi-person-badge text-teal me-2"></i>Informasi Pemilik / Anggota
                </h6>
                @if(auth()->user()->hasPermission('devices.edit'))
                <button type="button" class="btn btn-sm btn-outline-teal" data-bs-toggle="modal" data-bs-target="#editOwnerModal">
                    <i class="bi bi-pencil"></i> Edit
                </button>
                @endif
            </div>
            <div class="card-body p-4">
                @if($device->owner)
                <div class="table-responsive">
                    <table class="table table-sm table-borderless mb-0">
                        <tbody>
                            <tr>
                                <th class="text-secondary fw-normal w-40">Nama Pemilik</th>
                                <td class="fw-bold fs-6 text-dark">{{ $device->owner->nama }}</td>
                            </tr>
                            <tr>
                                <th class="text-secondary fw-normal">Status Penggunaan</th>
                                <td>
                                    @if($device->is_online)
                                        <span class="badge badge-compliant font-mono">
                                            <i class="bi bi-circle-fill text-success me-1" style="font-size: 8px;"></i>Aktif Menggunakan (Online)
                                        </span>
                                    @else
                                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle font-mono">
                                            <i class="bi bi-circle-fill text-danger me-1" style="font-size: 8px;"></i>Tidak Aktif / Offline
                                        </span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th class="text-secondary fw-normal">ID Anggota / Agen</th>
                                <td><span class="badge bg-light text-dark border font-mono fs-6">{{ $device->owner->id_anggota }}</span></td>
                            </tr>
                            <tr>
                                <th class="text-secondary fw-normal">Nomor Telepon</th>
                                <td>
                                    @if($device->owner->telepon)
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <a href="tel:{{ $device->owner->telepon }}" class="font-mono text-decoration-none fw-semibold">
                                            <i class="bi bi-telephone me-1"></i>{{ $device->owner->telepon }}
                                        </a>
                                        @php $waOwner = \App\Models\Device::formatWhatsappPhone($device->owner->telepon); @endphp
                                        @if($waOwner)
                                            <a href="https://wa.me/{{ $waOwner }}" target="_blank" rel="noopener" class="badge bg-success bg-opacity-10 text-success border border-success-subtle text-decoration-none">
                                                <i class="bi bi-whatsapp me-1"></i>WhatsApp
                                            </a>
                                        @endif
                                    </div>
                                    @else
                                    <span class="text-muted">-</span>
                                    @endif

                                    @php $detectedPhones = $device->detected_phone_numbers; @endphp
                                    @if(!empty($detectedPhones))
                                        <div class="mt-2 p-2 bg-teal-subtle rounded-2 border border-teal-subtle small">
                                            <div class="fw-semibold text-teal mb-1" style="font-size: 11px;">
                                                <i class="bi bi-sim-fill me-1"></i>Nomor SIM Terdeteksi di HP:
                                            </div>
                                            <div class="d-flex flex-wrap gap-2">
                                                @foreach($detectedPhones as $simNum)
                                                    @php $waSim = \App\Models\Device::formatWhatsappPhone($simNum); @endphp
                                                    <span class="badge bg-white text-dark border font-mono d-inline-flex align-items-center gap-2 py-1 px-2">
                                                        <span>{{ $simNum }}</span>
                                                        @if($waSim)
                                                            <a href="https://wa.me/{{ $waSim }}" target="_blank" rel="noopener" class="text-success text-decoration-none" title="Hubungi via WhatsApp">
                                                                <i class="bi bi-whatsapp"></i>
                                                            </a>
                                                        @endif
                                                    </span>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th class="text-secondary fw-normal">Departemen / Wilayah</th>
                                <td class="text-dark">{{ $device->owner->departemen ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th class="text-secondary fw-normal">Catatan Tambahan</th>
                                <td class="text-secondary small">{{ $device->owner->catatan ?? '-' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                @else
                <div class="text-center py-4 text-secondary">
                    <i class="bi bi-person-x fs-1 text-muted d-block mb-2"></i>
                    Perangkat ini belum ditautkan ke data pemilik/anggota manapun.
                    @if(auth()->user()->hasPermission('devices.edit'))
                    <div class="mt-3">
                        <button type="button" class="btn btn-sm btn-teal" data-bs-toggle="modal" data-bs-target="#editOwnerModal">
                            <i class="bi bi-plus-circle me-1"></i>Tautkan Pemilik Sekarang
                        </button>
                    </div>
                    @endif
                </div>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Real-Time GPS Location & Interactive Map Card -->
<div class="card card-mdm border-0 overflow-hidden mb-4">
    <div class="card-header bg-white py-3 px-4 d-flex align-items-center justify-content-between border-bottom flex-wrap gap-2">
        <div>
            <h6 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2">
                <i class="bi bi-geo-alt-fill text-teal"></i>
                <span>Pelacakan Lokasi GPS Perangkat (Real-Time Maps)</span>
                @if($device->has_location)
                    <span class="badge badge-compliant font-mono" style="font-size: 11px;">
                        <i class="bi bi-crosshair me-1"></i>Terkunci GPS
                    </span>
                @endif
            </h6>
            <span class="text-secondary small">
                @if($device->has_location)
                    Diperbarui: <strong>{{ $device->location_updated_at ? $device->location_updated_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i:s') . ' WIB (' . $device->location_updated_at->diffForHumans() . ')' : '-' }}</strong>
                    @if($device->location_accuracy)
                        • Akurasi ±{{ round($device->location_accuracy) }} meter
                    @endif
                @else
                    Menunggu kiriman titik koordinat dari aplikasi <strong>KitaPantau Location Service</strong> di perangkat
                @endif
            </span>
        </div>
        <div class="d-flex align-items-center gap-2">
            @if($device->has_location)
                <span class="badge bg-light text-dark border font-mono py-2 px-3">
                    {{ number_format($device->latitude, 6) }}, {{ number_format($device->longitude, 6) }}
                </span>
                <a href="{{ $device->google_maps_url }}" target="_blank" rel="noopener" class="btn btn-sm btn-teal d-flex align-items-center gap-1">
                    <i class="bi bi-map-fill"></i>
                    <span>Buka di Google Maps</span>
                </a>
            @else
                <a href="{{ route('apps.search') }}" class="btn btn-sm btn-outline-teal d-flex align-items-center gap-1">
                    <i class="bi bi-cloud-arrow-up-fill"></i>
                    <span>Pasang APK Pelacak Lokasi</span>
                </a>
            @endif
        </div>
    </div>
    <div class="card-body p-0">
        @if($device->has_location)
            <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="" />
            <div id="deviceLocationMap" style="height: 360px; width: 100%; z-index: 1;"></div>
            <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    var lat = {{ (float) $device->latitude }};
                    var lng = {{ (float) $device->longitude }};
                    var acc = {{ (float) ($device->location_accuracy ?? 25) }};
                    var map = L.map('deviceLocationMap').setView([lat, lng], 16);
                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        maxZoom: 19,
                        attribution: '&copy; OpenStreetMap'
                    }).addTo(map);
                    var marker = L.marker([lat, lng]).addTo(map);
                    marker.bindPopup(
                        "<strong>{{ addslashes($device->owner->nama ?? $device->human_model_name) }}</strong><br>" +
                        "<span style='font-size:12px;'>{{ addslashes($device->human_model_name) }} ({{ addslashes($device->imei ?? '-') }})</span><br>" +
                        "<span style='font-size:11px;color:#0D9488;'>Koordinat: " + lat.toFixed(6) + ", " + lng.toFixed(6) + "</span>"
                    ).openPopup();
                    if (acc > 0) {
                        L.circle([lat, lng], {
                            color: '#0D9488',
                            fillColor: '#0D9488',
                            fillOpacity: 0.12,
                            radius: acc
                        }).addTo(map);
                    }
                });
            </script>
        @else
            <div class="p-4 text-center text-secondary bg-light bg-opacity-50">
                <i class="bi bi-geo-alt text-muted fs-2 d-block mb-2"></i>
                <div class="fw-semibold text-dark mb-1">Titik Koordinat GPS Belum Masuk</div>
                <p class="small text-secondary mb-0 mx-auto" style="max-width: 620px;">
                    Pastikan aplikasi <strong>KitaPantau Location Service (<code>com.amanin.mdm.locationagent</code>)</strong> sudah diunggah ke tab <strong>Aplikasi Pribadi (Private Apps)</strong> dan dipasang sebagai <code>FORCE_INSTALLED</code> pada Policy perangkat ini.
                </p>
            </div>
        @endif
    </div>
</div>

<!-- Device Activity Log Timeline Card -->
<div class="card card-mdm border-0 overflow-hidden mb-4" id="device-activity-log">
    <div class="card-header bg-white py-3 px-4 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-2">
            <h6 class="fw-bold mb-0 text-dark">
                <i class="bi bi-activity text-teal me-2"></i>Log Aktivitas Perangkat
            </h6>
            <span class="badge bg-teal-subtle text-teal border border-teal-subtle font-mono" id="activityCountBadge">
                {{ $activityLogs->count() }} event
            </span>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-1" id="activityFilterBar">
            @php
                $securityAlertsCount = $activityLogs->where('category', 'security')->count();
                $activityFilters = [
                    'all'      => 'Semua',
                    'security' => 'Keamanan',
                    'sim'      => 'SIM',
                    'power'    => 'Daya & Reboot',
                    'location' => 'Lokasi',
                    'app'      => 'Aplikasi',
                    'admin'    => 'Aksi Admin',
                ];
            @endphp
            @foreach($activityFilters as $fKey => $fLabel)
                <button type="button"
                    class="btn btn-sm {{ $fKey === 'all' ? 'btn-teal text-white' : ($fKey === 'security' && $securityAlertsCount > 0 ? 'btn-outline-danger' : 'btn-outline-secondary') }} py-1 px-2.5 activity-filter-btn"
                    style="font-size: 11.5px; border-radius: 999px;"
                    data-filter="{{ $fKey }}">
                    {{ $fLabel }}
                    @if($fKey === 'security' && $securityAlertsCount > 0)
                        <span class="badge bg-danger text-white ms-1" style="font-size: 9.5px;">{{ $securityAlertsCount }}</span>
                    @endif
                </button>
            @endforeach
        </div>
    </div>

    <div class="card-body p-0">
        @if($activityLogs->isNotEmpty())
            <div class="list-group list-group-flush" id="deviceActivityList">
                @foreach($activityLogs as $idx => $act)
                    @php
                        $actMeta = $act->metadata ?? [];
                        $actTime = $act->occurred_at ? $act->occurred_at->copy()->timezone('Asia/Jakarta') : null;
                        $hasCoords = isset($actMeta['latitude'], $actMeta['longitude']);
                    @endphp
                    <div class="list-group-item px-4 py-3 activity-log-row {{ $idx >= 10 ? 'd-none' : '' }}" data-category="{{ $act->category }}">
                        <div class="d-flex align-items-start gap-3">
                            <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 {{ $act->dot_color_class }}" style="width: 34px; height: 34px; font-size: 14px;">
                                <i class="bi {{ $act->icon_class }}"></i>
                            </div>
                            <div class="flex-grow-1 min-w-0">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        <span class="fw-semibold text-dark" style="font-size: 13.5px;">{{ $act->title }}</span>
                                        <span class="badge {{ $act->badge_class }}" style="font-size: 10px;">
                                            {{ $act->category_label }}
                                        </span>
                                    </div>
                                    @if($actTime)
                                        <div class="text-muted small font-mono text-nowrap" style="font-size: 11.5px;" title="{{ $actTime->format('d M Y, H:i:s') }} WIB">
                                            <i class="bi bi-clock me-1"></i>{{ $actTime->format('d M Y, H:i') }} WIB
                                            <span class="text-secondary">({{ $actTime->diffForHumans() }})</span>
                                        </div>
                                    @endif
                                </div>

                                @if($act->description)
                                    <div class="text-secondary small mt-1" style="font-size: 12.5px;">
                                        {{ $act->description }}
                                    </div>
                                @endif

                                @if($hasCoords)
                                    <div class="mt-1.5">
                                        <a href="https://www.google.com/maps?q={{ $actMeta['latitude'] }},{{ $actMeta['longitude'] }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-teal py-0 px-2" style="font-size: 11px;">
                                            <i class="bi bi-geo-alt-fill me-1"></i>Lihat di Google Maps
                                        </a>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="p-3 text-center bg-light bg-opacity-50 border-top d-none" id="activityEmptyFilterState">
                <span class="small text-secondary">Belum ada aktivitas pada kategori ini.</span>
            </div>

            @if($activityLogs->count() > 10)
            <div class="card-footer bg-white border-top py-2.5 px-4 text-center" id="activityLoadMoreWrap">
                <button type="button" class="btn btn-sm btn-outline-secondary px-3" id="activityShowAllBtn" style="font-size: 12px;">
                    <i class="bi bi-chevron-down me-1"></i>Tampilkan Semua ({{ $activityLogs->count() }} Event)
                </button>
            </div>
            @endif

            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    const filterBtns = document.querySelectorAll('#activityFilterBar .activity-filter-btn');
                    const rows = Array.from(document.querySelectorAll('#deviceActivityList .activity-log-row'));
                    const emptyState = document.getElementById('activityEmptyFilterState');
                    const loadMoreWrap = document.getElementById('activityLoadMoreWrap');
                    const showAllBtn = document.getElementById('activityShowAllBtn');
                    const countBadge = document.getElementById('activityCountBadge');
                    let activeFilter = 'all';
                    let expanded = false;

                    function applyActivityFilter() {
                        let matched = 0;
                        rows.forEach((row) => {
                            const match = activeFilter === 'all' || row.dataset.category === activeFilter;
                            if (match) {
                                matched++;
                                if (expanded || matched <= 10) {
                                    row.classList.remove('d-none');
                                } else {
                                    row.classList.add('d-none');
                                }
                            } else {
                                row.classList.add('d-none');
                            }
                        });

                        if (countBadge) countBadge.textContent = matched + ' event';
                        if (emptyState) emptyState.classList.toggle('d-none', matched > 0);
                        if (loadMoreWrap) {
                            const hasMore = !expanded && matched > 10;
                            loadMoreWrap.classList.toggle('d-none', !hasMore);
                            if (showAllBtn && hasMore) {
                                showAllBtn.innerHTML = `<i class="bi bi-chevron-down me-1"></i>Tampilkan Semua (${matched} Event)`;
                            }
                        }
                    }

                    filterBtns.forEach((btn) => {
                        btn.addEventListener('click', function () {
                            activeFilter = this.dataset.filter;
                            expanded = false;
                            filterBtns.forEach((b) => {
                                b.classList.remove('btn-teal', 'text-white');
                                b.classList.add('btn-outline-secondary');
                            });
                            this.classList.remove('btn-outline-secondary');
                            this.classList.add('btn-teal', 'text-white');
                            applyActivityFilter();
                        });
                    });

                    if (showAllBtn) {
                        showAllBtn.addEventListener('click', function () {
                            expanded = true;
                            applyActivityFilter();
                        });
                    }
                });
            </script>
        @else
            <div class="p-4 text-center text-secondary bg-light bg-opacity-50">
                <i class="bi bi-activity text-muted fs-2 d-block mb-2"></i>
                <div class="fw-semibold text-dark mb-1">Belum Ada Log Aktivitas Perangkat</div>
                <p class="small text-secondary mb-0">
                    Aktivitas SIM, baterai, restart, perpindahan lokasi, dan aksi admin akan tercatat otomatis di sini.
                </p>
            </div>
        @endif
    </div>
</div>

<!-- Installed Applications Card -->
@php
    $appReports = $device->raw_device_data['applicationReports'] ?? [];
    $userApps = [];
    
    foreach ($appReports as $app) {
        $src = $app['applicationSource'] ?? '';
        $pkg = $app['packageName'] ?? '';
        $isUser = $src === 'INSTALLED_FROM_PLAY_STORE' 
            || ($app['userFacingType'] ?? '') === 'USER_FACING' 
            || ($app['installerPackageName'] ?? '') === 'com.android.vending'
            || str_contains($pkg, 'amanin.mdm');
        if ($isUser) {
            $userApps[] = $app;
        }
    }
    
    usort($userApps, fn($a, $b) => strcasecmp($a['displayName'] ?? $a['packageName'] ?? '', $b['displayName'] ?? $b['packageName'] ?? ''));
    $userAppsCount = count($userApps);
@endphp

<div class="card card-mdm border-0 overflow-hidden mb-4">
    <div class="card-header bg-white py-3 px-4 border-bottom d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div class="d-flex align-items-center gap-2">
            <h6 class="fw-bold mb-0 text-dark">
                <i class="bi bi-grid-fill text-teal me-2"></i>Daftar Aplikasi Terpasang
            </h6>
            @if($userAppsCount > 0)
                <span class="badge bg-teal bg-opacity-10 text-teal fw-semibold">
                    {{ $userAppsCount }} Aplikasi Pengguna
                </span>
            @endif
        </div>
    </div>

    @if($userAppsCount > 0)
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" id="installedAppsTable">
            <thead class="table-tosca">
                <tr>
                    <th scope="col" class="ps-4">Aplikasi & Nama Paket</th>
                    <th scope="col">Tipe / Sumber</th>
                    <th scope="col">Versi</th>
                    <th scope="col">Aktivitas Terakhir</th>
                    <th scope="col" class="pe-4 text-end">Status</th>
                </tr>
            </thead>
            <tbody id="installedAppsTbody">
                @foreach($userApps as $idx => $app)
                    @php
                        $src = $app['applicationSource'] ?? '';
                        $events = $app['events'] ?? [];
                        $latestEvent = !empty($events) ? end($events) : null;
                    @endphp
                    <tr class="user-app-row" data-index="{{ $idx }}">
                        <td class="ps-4">
                            <div class="d-flex align-items-center gap-2">
                                <div class="rounded-3 p-2 bg-light border text-center" style="width: 36px; height: 36px; display: flex; align-items: center; justify-content: center;">
                                    @if(stripos($app['packageName'] ?? '', 'whatsapp') !== false)
                                        <i class="bi bi-whatsapp text-success fs-5"></i>
                                    @elseif(stripos($app['packageName'] ?? '', 'youtube') !== false)
                                        <i class="bi bi-youtube text-danger fs-5"></i>
                                    @elseif(stripos($app['packageName'] ?? '', 'facebook') !== false)
                                        <i class="bi bi-facebook text-primary fs-5"></i>
                                    @elseif(stripos($app['packageName'] ?? '', 'instagram') !== false)
                                        <i class="bi bi-instagram text-danger fs-5"></i>
                                    @elseif(stripos($app['packageName'] ?? '', 'tiktok') !== false)
                                        <i class="bi bi-tiktok text-dark fs-5"></i>
                                    @elseif(stripos($app['packageName'] ?? '', 'google') !== false || stripos($app['packageName'] ?? '', 'chrome') !== false)
                                        <i class="bi bi-google text-primary fs-5"></i>
                                    @elseif(stripos($app['packageName'] ?? '', 'amanin') !== false)
                                        <i class="bi bi-shield-check text-teal fs-5"></i>
                                    @else
                                        <i class="bi bi-app text-teal fs-5"></i>
                                    @endif
                                </div>
                                <div>
                                    <div class="fw-bold text-dark small d-flex align-items-center gap-2 flex-wrap">
                                        <span>{{ $app['displayName'] ?? $app['packageName'] }}</span>
                                        @if(($device->last_app_usage['package_name'] ?? null) === ($app['packageName'] ?? ''))
                                            <span class="badge bg-success bg-opacity-10 text-success border border-success-subtle py-0 px-1.5" style="font-size: 10px;">
                                                <i class="bi bi-play-circle-fill me-1"></i>Terakhir Dibuka
                                            </span>
                                        @endif
                                    </div>
                                    <div class="text-muted font-mono" style="font-size: 11px;">
                                        {{ $app['packageName'] }}
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td>
                            @if(str_contains($app['packageName'] ?? '', 'amanin.mdm'))
                                <span class="badge bg-teal bg-opacity-10 text-teal border border-teal-subtle small">
                                    <i class="bi bi-shield-check me-1"></i>MDM Enterprise
                                </span>
                            @elseif($src === 'INSTALLED_FROM_PLAY_STORE')
                                <span class="badge bg-success bg-opacity-10 text-success border border-success-subtle small">
                                    <i class="bi bi-google-play me-1"></i>Play Store
                                </span>
                            @elseif($src === 'SYSTEM_APP_UPDATED_VERSION')
                                <span class="badge bg-info bg-opacity-10 text-info border border-info-subtle small">
                                    <i class="bi bi-arrow-repeat me-1"></i>Sistem (Update)
                                </span>
                            @elseif($src === 'SYSTEM_APP_FACTORY_VERSION')
                                <span class="badge bg-secondary bg-opacity-10 text-secondary border small">
                                    <i class="bi bi-cpu me-1"></i>Bawaan Pabrik
                                </span>
                            @else
                                <span class="badge bg-light text-secondary border small">
                                    {{ $src ?: 'Lokal' }}
                                </span>
                            @endif
                        </td>
                        <td>
                            <span class="text-secondary small font-mono">
                                {{ $app['versionName'] ?? $app['versionCode'] ?? '-' }}
                            </span>
                        </td>
                        <td>
                            @if($latestEvent)
                                <div class="d-flex align-items-center gap-1">
                                    @php
                                        $evType = $latestEvent['eventType'] ?? '';
                                        $evBadge = match($evType) {
                                            'INSTALLED' => 'bg-success bg-opacity-10 text-success',
                                            'REPLACED'  => 'bg-primary bg-opacity-10 text-primary',
                                            'CHANGED'   => 'bg-warning bg-opacity-10 text-warning',
                                            'REMOVED'   => 'bg-danger bg-opacity-10 text-danger',
                                            default     => 'bg-light text-secondary border'
                                        };
                                        $evLabel = match($evType) {
                                            'INSTALLED' => 'Dipasang',
                                            'REPLACED'  => 'Diperbarui',
                                            'CHANGED'   => 'Diubah',
                                            'REMOVED'   => 'Dihapus',
                                            default     => $evType
                                        };
                                    @endphp
                                    <span class="badge {{ $evBadge }}" style="font-size: 10px;">
                                        {{ $evLabel }}
                                    </span>
                                    @if(!empty($latestEvent['createTime']))
                                        <span class="text-muted small" style="font-size: 11px;">
                                            {{ \Carbon\Carbon::parse($latestEvent['createTime'])->timezone('Asia/Jakarta')->format('d/m/y H:i') }}
                                        </span>
                                    @endif
                                </div>
                            @else
                                <span class="text-muted small">-</span>
                            @endif
                        </td>
                        <td class="pe-4 text-end">
                            @if(($app['state'] ?? 'INSTALLED') === 'INSTALLED')
                                <span class="badge bg-success-subtle text-success small">
                                    <i class="bi bi-check2-circle me-1"></i>Terpasang
                                </span>
                            @else
                                <span class="badge bg-danger-subtle text-danger small">
                                    <i class="bi bi-x-circle me-1"></i>{{ $app['state'] ?? 'Nonaktif' }}
                                </span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <!-- Pagination Footer -->
    <div class="card-footer bg-white border-top py-3 px-4 d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div class="small text-muted" id="appPaginationInfo">
            Menampilkan <span class="fw-semibold text-dark" id="appPageStart">1</span>-<span class="fw-semibold text-dark" id="appPageEnd">{{ min(5, $userAppsCount) }}</span> dari <span class="fw-semibold text-dark">{{ $userAppsCount }}</span> aplikasi pengguna
        </div>
        <nav aria-label="Aplikasi Pagination">
            <ul class="pagination pagination-sm mb-0" id="appPaginationUl">
                <!-- Injected via JavaScript -->
            </ul>
        </nav>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const pageSize = 5;
            const rows = Array.from(document.querySelectorAll('#installedAppsTbody .user-app-row'));
            const totalRows = rows.length;
            const totalPages = Math.ceil(totalRows / pageSize) || 1;
            let currentPage = 1;

            function renderAppPage(page) {
                if (page < 1) page = 1;
                if (page > totalPages) page = totalPages;
                currentPage = page;

                const startIdx = (currentPage - 1) * pageSize;
                const endIdx = Math.min(startIdx + pageSize, totalRows);

                rows.forEach((row, idx) => {
                    if (idx >= startIdx && idx < endIdx) {
                        row.classList.remove('d-none');
                    } else {
                        row.classList.add('d-none');
                    }
                });

                const startSpan = document.getElementById('appPageStart');
                const endSpan = document.getElementById('appPageEnd');
                if (startSpan) startSpan.textContent = totalRows > 0 ? (startIdx + 1) : 0;
                if (endSpan) endSpan.textContent = endIdx;

                renderPaginationButtons();
            }

            function renderPaginationButtons() {
                const ul = document.getElementById('appPaginationUl');
                if (!ul) return;
                ul.innerHTML = '';

                if (totalPages <= 1) return;

                // Prev Button
                const prevLi = document.createElement('li');
                prevLi.className = `page-item ${currentPage === 1 ? 'disabled' : ''}`;
                prevLi.innerHTML = `<button type="button" class="page-link py-1 px-2.5"><i class="bi bi-chevron-left me-1"></i>Sebelumnya</button>`;
                prevLi.onclick = function (e) {
                    e.preventDefault();
                    if (currentPage > 1) renderAppPage(currentPage - 1);
                };
                ul.appendChild(prevLi);

                // Page numbers
                for (let i = 1; i <= totalPages; i++) {
                    if (i === 1 || i === totalPages || (i >= currentPage - 1 && i <= currentPage + 1)) {
                        const pageLi = document.createElement('li');
                        pageLi.className = `page-item ${i === currentPage ? 'active' : ''}`;
                        pageLi.innerHTML = `<button type="button" class="page-link py-1 px-2.5">${i}</button>`;
                        const targetPage = i;
                        pageLi.onclick = function (e) {
                            e.preventDefault();
                            renderAppPage(targetPage);
                        };
                        ul.appendChild(pageLi);
                    } else if (i === currentPage - 2 || i === currentPage + 2) {
                        const dotsLi = document.createElement('li');
                        dotsLi.className = 'page-item disabled';
                        dotsLi.innerHTML = `<span class="page-link py-1 px-2">...</span>`;
                        ul.appendChild(dotsLi);
                    }
                }

                // Next Button
                const nextLi = document.createElement('li');
                nextLi.className = `page-item ${currentPage === totalPages ? 'disabled' : ''}`;
                nextLi.innerHTML = `<button type="button" class="page-link py-1 px-2.5">Selanjutnya<i class="bi bi-chevron-right ms-1"></i></button>`;
                nextLi.onclick = function (e) {
                    e.preventDefault();
                    if (currentPage < totalPages) renderAppPage(currentPage + 1);
                };
                ul.appendChild(nextLi);
            }

            renderAppPage(1);
        });
    </script>
    @else
    <div class="p-4 text-center text-secondary bg-light bg-opacity-50">
        <i class="bi bi-grid text-muted fs-2 d-block mb-2"></i>
        <div class="fw-semibold text-dark mb-1">Belum Ada Aplikasi Pengguna Terpasang</div>
        <p class="small text-secondary mb-0 mx-auto" style="max-width: 580px;">
            Aplikasi yang dipasang pengguna atau melalui Google Play Store akan ditampilkan di sini.
        </p>
    </div>
    @endif
</div>

<!-- Command History Audit Table -->
<div class="card card-mdm border-0 overflow-hidden mb-4">
    <div class="card-header bg-white py-3 px-4 border-bottom">
        <h6 class="fw-bold mb-0 text-dark">
            <i class="bi bi-clock-history text-teal me-2"></i>Riwayat Perintah Jarak Jauh (Audit Log)
        </h6>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-tosca">
                <tr>
                    <th scope="col" class="ps-4">Waktu Eksekusi</th>
                    <th scope="col">Jenis Perintah</th>
                    <th scope="col">Operator</th>
                    <th scope="col">Status</th>
                    <th scope="col">AMAPI Command ID</th>
                    <th scope="col" class="pe-4">Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($device->commands as $cmd)
                <tr>
                    <td class="ps-4 text-secondary small font-mono">
                        {{ $cmd->created_at->format('d M Y H:i:s') }}
                    </td>
                    <td>
                        <span class="badge bg-light text-dark border font-mono">
                            {{ $cmd->command_type }}
                        </span>
                    </td>
                    <td>
                        {{ $cmd->issuedBy->name ?? $cmd->issuedBy->username ?? 'System' }}
                    </td>
                    <td>
                        @if($cmd->status === 'SUCCESS')
                            <span class="badge badge-compliant"><i class="bi bi-check-circle-fill"></i> SUKSES</span>
                        @elseif($cmd->status === 'PENDING')
                            <span class="badge badge-pending-custom"><i class="bi bi-hourglass-split"></i> PENDING</span>
                        @else
                            <span class="badge badge-lost-mode"><i class="bi bi-x-circle-fill"></i> GAGAL</span>
                        @endif
                    </td>
                    <td>
                        <span class="amapi-path text-muted small">
                            {{ $cmd->amapi_command_id ? basename($cmd->amapi_command_id) : '-' }}
                        </span>
                    </td>
                    <td class="pe-4 text-secondary small">
                        {{ $cmd->error_message ?? '-' }}
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="text-center py-4 text-muted small">
                        Belum ada riwayat perintah yang dikirimkan ke perangkat ini.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- MODALS -->

<!-- 1. Reset PIN Modal -->
<div class="modal fade" id="resetPinModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <form action="{{ route('devices.command', $device->id) }}" method="POST">
                @csrf
                <input type="hidden" name="command_type" value="RESET_PASSWORD">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold text-dark">Reset PIN / Password Perangkat</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <p class="text-secondary small mb-3">
                        Perintah ini akan mengubah PIN layar kunci perangkat secara remote dan langsung memaksa penguncian layar.
                    </p>
                    <div class="mb-3">
                        <label for="new_password" class="form-label small fw-semibold">PIN / Password Baru</label>
                        <input type="text" name="new_password" id="new_password" class="form-control font-mono" placeholder="Contoh: 123456" required>
                    </div>
                </div>
                <div class="modal-footer border-top bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm">Kirim Perintah Reset</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Konfirmasi Kunci Perangkat (Gagal Bayar) -->
@if($device->state !== 'DELETED' && $device->policy_id !== 'Gagal_bayar' && $device->policy_id !== 'Lunas')
<div class="modal fade" id="lockDeviceModal" tabindex="-1" aria-labelledby="lockDeviceModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="{{ route('devices.lock', $device->id) }}" method="POST">
                @csrf
                <div class="modal-header border-bottom bg-danger text-white">
                    <h5 class="modal-title fw-bold" id="lockDeviceModalLabel">
                        <i class="bi bi-shield-lock-fill me-2"></i>Kunci Perangkat (Gagal Bayar)
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="alert alert-danger bg-danger bg-opacity-10 border border-danger-subtle d-flex align-items-center gap-2 mb-3">
                        <i class="bi bi-exclamation-triangle-fill text-danger fs-4 flex-shrink-0"></i>
                        <span class="small fw-semibold text-danger">Perhatian: Kebijakan perangkat akan dialihkan ke <u>Gagal Bayar</u>.</span>
                    </div>

                    <p class="text-secondary small mb-3">
                        Dengan mengunci perangkat <strong>{{ $device->device_id }}</strong>:
                    </p>
                    <ul class="text-secondary small mb-3 ps-3">
                        <li><strong class="text-danger"><i class="bi bi-lock-fill me-1"></i>Layar Kiosk Terkunci:</strong> Layar ponsel akan langsung dialihkan ke tampilan Kiosk pengingat pembayaran tagihan.</li>
                        <li><strong class="text-danger"><i class="bi bi-slash-circle me-1"></i>Aplikasi Lain Diblokir:</strong> Pengguna tidak dapat membuka aplikasi lain atau mengakses pengaturan ponsel.</li>
                        <li><strong class="text-dark"><i class="bi bi-geo-alt-fill me-1"></i>Pelacakan GPS Tetap Aktif:</strong> Lokasi GPS dan telemetri tetap berjalan di latar belakang untuk pemantauan aset.</li>
                    </ul>

                    <p class="text-muted small fst-italic mb-0">
                        Apakah Anda yakin ingin mengunci perangkat ini sekarang?
                    </p>
                </div>
                <div class="modal-footer border-top bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger btn-sm fw-semibold d-inline-flex align-items-center gap-1 shadow-sm">
                        <i class="bi bi-lock-fill"></i> Ya, Kunci Perangkat
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

<!-- Modal Konfirmasi Buka Kunci Perangkat (Mode Kiosk Normal) -->
@if($device->state !== 'DELETED' && $device->policy_id === 'Gagal_bayar')
<div class="modal fade" id="unlockDeviceModal" tabindex="-1" aria-labelledby="unlockDeviceModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="{{ route('devices.unlock', $device->id) }}" method="POST">
                @csrf
                <div class="modal-header border-bottom bg-warning text-dark">
                    <h5 class="modal-title fw-bold" id="unlockDeviceModalLabel">
                        <i class="bi bi-unlock-fill me-2"></i>Buka Kunci Perangkat
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="alert alert-warning bg-warning bg-opacity-10 border border-warning-subtle d-flex align-items-center gap-2 mb-3">
                        <i class="bi bi-info-circle-fill text-warning fs-4 flex-shrink-0"></i>
                        <span class="small fw-semibold text-dark">Kebijakan perangkat akan dikembalikan ke <u>Mode Kiosk Normal</u>.</span>
                    </div>

                    <p class="text-secondary small mb-3">
                        Dengan membuka kunci perangkat <strong>{{ $device->device_id }}</strong>:
                    </p>
                    <ul class="text-secondary small mb-3 ps-3">
                        <li><strong class="text-success"><i class="bi bi-check-circle me-1"></i>Layar Kunci Dibuka:</strong> Layar ponsel akan terbebas dari tampilan pengingat pembayaran tagihan.</li>
                        <li><strong class="text-success"><i class="bi bi-phone me-1"></i>Fungsi Normal:</strong> Pengguna dapat kembali menggunakan ponsel seperti biasa.</li>
                        <li><strong class="text-dark"><i class="bi bi-shield-check me-1"></i>Pengawasan MDM Berlanjut:</strong> Pengawasan aset dan pelacakan agen KitaPantau tetap aktif di latar belakang.</li>
                    </ul>

                    <p class="text-muted small fst-italic mb-0">
                        Apakah Anda yakin ingin membuka kunci perangkat ini?
                    </p>
                </div>
                <div class="modal-footer border-top bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning text-dark btn-sm fw-semibold d-inline-flex align-items-center gap-1 shadow-sm">
                        <i class="bi bi-unlock-fill"></i> Ya, Buka Kunci Perangkat
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

<!-- 4. Edit Owner Modal -->
<div class="modal fade" id="editOwnerModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <form action="{{ route('owners.store') }}" method="POST">
                @csrf
                <input type="hidden" name="device_id" value="{{ $device->device_id }}">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold text-dark">Data Pemilik / Anggota</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="nama" class="form-label small fw-semibold">Nama Lengkap</label>
                        <input type="text" name="nama" id="nama" class="form-control" value="{{ $device->owner->nama ?? '' }}" required>
                    </div>
                    <div class="mb-3">
                        <label for="id_anggota" class="form-label small fw-semibold">ID Pengguna</label>
                        <input type="text" name="id_anggota" id="id_anggota" class="form-control font-mono bg-light text-muted" value="{{ $device->owner->id_anggota ?? '' }}" readonly>
                    </div>
                    <div class="mb-3">
                        <label for="telepon" class="form-label small fw-semibold">Nomor Telepon</label>
                        <input type="text" name="telepon" id="telepon" class="form-control font-mono" value="{{ $device->owner->telepon ?? '' }}">
                    </div>
                    <div class="mb-3">
                        <label for="departemen" class="form-label small fw-semibold">Departemen / Wilayah</label>
                        <input type="text" name="departemen" id="departemen" class="form-control" value="{{ $device->owner->departemen ?? '' }}">
                    </div>
                    <div class="mb-3">
                        <label for="catatan" class="form-label small fw-semibold">Catatan</label>
                        <textarea name="catatan" id="catatan" class="form-control" rows="2">{{ $device->owner->catatan ?? '' }}</textarea>
                    </div>
                </div>
                <div class="modal-footer border-top bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-teal btn-sm">Simpan Data Pemilik</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Konfirmasi Pelepasan Perangkat (Lunas) -->
@if($device->state !== 'DELETED' && $device->policy_id !== 'Lunas')
<div class="modal fade" id="releaseLunasModal" tabindex="-1" aria-labelledby="releaseLunasModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="{{ route('devices.release', $device->id) }}" method="POST">
                @csrf
                <div class="modal-header border-bottom bg-success bg-opacity-10 py-3">
                    <h5 class="modal-title fw-bold text-success d-flex align-items-center gap-2" id="releaseLunasModalLabel">
                        <i class="bi bi-patch-check-fill"></i>
                        <span>Konfirmasi Pelepasan Perangkat (Lunas)</span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="alert alert-success d-flex align-items-start gap-2 mb-3">
                        <i class="bi bi-info-circle-fill fs-5 mt-1"></i>
                        <div class="small">
                            Nasabah <strong>{{ $device->owner?->nama ?? 'Nasabah' }}</strong> (Model: <strong>{{ $device->human_model_name }}</strong>) telah menyelesaikan kewajiban/cicilan perangkat.
                        </div>
                    </div>

                    <p class="text-secondary small mb-3">
                        Dengan melepaskan perangkat ke status <strong>Lunas</strong>:
                    </p>
                    <ul class="text-secondary small mb-3 ps-3">
                        <li><strong class="text-success"><i class="bi bi-check-circle me-1"></i>Data Pribadi Aman:</strong> Foto, chat WhatsApp, dan aplikasi nasabah <strong>TIDAK AKAN DIHAPUS</strong>.</li>
                        <li><strong class="text-success"><i class="bi bi-check-circle me-1"></i>Pelacak Lokasi Nonaktif:</strong> Aplikasi agen pelacak dicabut dari status wajib dan berhenti melacak.</li>
                        <li><strong class="text-success"><i class="bi bi-check-circle me-1"></i>FRP Kantor Dicabut:</strong> Proteksi reset kantor dinonaktifkan, nasabah bebas reset pabrik sendiri tanpa terkunci akun kantor.</li>
                        <li><strong class="text-success"><i class="bi bi-check-circle me-1"></i>Bebas Batasan:</strong> Semua kunci layar tagihan dan pembatasan operasional dinonaktifkan.</li>
                    </ul>

                    <p class="text-muted small fst-italic mb-0">
                        Apakah Anda yakin ingin melepaskan perangkat ini sekarang?
                    </p>
                </div>
                <div class="modal-footer border-top bg-light py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success btn-sm fw-semibold d-inline-flex align-items-center gap-1">
                        <i class="bi bi-patch-check-fill"></i> Ya, Lepaskan Perangkat (Lunas)
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

<!-- Modal Konfirmasi Pengembalian ke Status Cicilan (Mode Kiosk) -->
@if($device->state !== 'DELETED' && $device->policy_id === 'Lunas')
<div class="modal fade" id="restoreInstallmentModal" tabindex="-1" aria-labelledby="restoreInstallmentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="{{ route('devices.restore-installment', $device->id) }}" method="POST">
                @csrf
                <div class="modal-header border-bottom bg-teal bg-opacity-10 py-3">
                    <h5 class="modal-title fw-bold text-teal d-flex align-items-center gap-2" id="restoreInstallmentModalLabel">
                        <i class="bi bi-arrow-repeat"></i>
                        <span>Konfirmasi Pengembalian ke Status Cicilan</span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="alert alert-info d-flex align-items-start gap-2 mb-3">
                        <i class="bi bi-info-circle-fill fs-5 mt-1 text-teal"></i>
                        <div class="small text-dark">
                            Perangkat nasabah <strong>{{ $device->owner?->nama ?? 'Nasabah' }}</strong> (Model: <strong>{{ $device->human_model_name }}</strong>) akan dikembalikan dari status <strong>Lunas</strong> ke <strong>Masa Cicilan Aktif (Mode Kiosk)</strong>.
                        </div>
                    </div>

                    <p class="text-secondary small mb-2">
                        Dengan mengembalikan ke status cicilan:
                    </p>
                    <ul class="text-secondary small mb-3 ps-3">
                        <li><strong class="text-dark"><i class="bi bi-shield-check text-teal me-1"></i>Proteksi Enterprise Aktif:</strong> Akun FRP kantor akan kembali melindungi perangkat dari reset tanpa izin.</li>
                        <li><strong class="text-dark"><i class="bi bi-geo-alt text-teal me-1"></i>Pelacak Lokasi Diwajibkan:</strong> Aplikasi agen pelacak akan otomatis kembali berstatus wajib (FORCE_INSTALLED).</li>
                        <li><strong class="text-dark"><i class="bi bi-phone text-teal me-1"></i>Mode Kiosk Diterapkan:</strong> Kebijakan cicilan normal kembali mengontrol perangkat nasabah.</li>
                    </ul>

                    <p class="text-muted small fst-italic mb-0">
                        Pastikan perangkat nasabah terhubung ke jaringan internet agar kebijakan baru dapat langsung disinkronkan oleh Google.
                    </p>
                </div>
                <div class="modal-footer border-top bg-light py-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-teal btn-sm fw-semibold d-inline-flex align-items-center gap-1">
                        <i class="bi bi-arrow-repeat"></i> Ya, Kembalikan ke Cicilan (Mode Kiosk)
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

@if(auth()->user()->isAdmin())
<!-- 5. Unenroll Double Confirmation Modal (Superadmin Only) -->
<div class="modal fade" id="unenrollModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <form action="{{ route('devices.unenroll', $device->id) }}" method="POST">
                @csrf
                @method('DELETE')
                <div class="modal-header border-bottom bg-danger bg-opacity-10">
                    <h5 class="modal-title fw-bold text-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i>Konfirmasi Hapus / Unenroll</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <p class="text-danger fw-semibold small mb-2">
                        PERINGATAN: Tindakan ini akan menghapus perangkat dari pengelolaan enterprise dan melakukan factory reset/wipe!
                    </p>
                    <p class="text-secondary small">
                        Ketik <strong class="text-dark">UNENROLL</strong> pada kolom di bawah ini untuk mengonfirmasi:
                    </p>
                    <input type="text" id="confirmText" class="form-control font-mono" placeholder="Ketik UNENROLL" oninput="document.getElementById('btnUnenrollSubmit').disabled = (this.value !== 'UNENROLL')">
                </div>
                <div class="modal-footer border-top bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" id="btnUnenrollSubmit" class="btn btn-danger btn-sm" disabled>
                        Ya, Unenroll Perangkat Ini
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

<!-- 6. Edit Marketing Model Name Modal -->
<div class="modal fade" id="editModelNameModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <form action="{{ route('devices.rename-model', $device->id) }}" method="POST">
                @csrf
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold text-dark"><i class="bi bi-pencil-square text-teal me-2"></i>Ubah Nama Komersial Model</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Kode Model Pabrik</label>
                        <input type="text" class="form-control bg-light font-mono" value="{{ $device->hardware_model ?? '-' }}" readonly>
                        <span class="text-muted small" style="font-size: 11px;">Kode model hardware bawaan dari Google AMAPI</span>
                    </div>

                    <div class="mb-3">
                        <label for="marketing_name" class="form-label small fw-semibold text-secondary">Nama Komersial / Tipe HP <span class="text-danger">*</span></label>
                        <input type="text" name="marketing_name" id="marketing_name" class="form-control" value="{{ $device->marketing_name ?? $device->human_model_name }}" placeholder="Contoh: Vivo Y29 5G, Samsung Galaxy A55" required>
                    </div>

                    <div class="form-check p-3 bg-light rounded border">
                        <input class="form-check-input" type="checkbox" name="apply_to_all_same_model" value="1" id="applyAllCheck" checked>
                        <label class="form-check-label small text-dark fw-semibold" for="applyAllCheck">
                            Terapkan ke seluruh perangkat lain dengan kode tipe ini ({{ $device->hardware_model }})
                        </label>
                        <span class="text-muted d-block small" style="font-size: 11px;">Otomatis memperbarui nama di semua perangkat sejenis di dashboard</span>
                    </div>
                </div>
                <div class="modal-footer border-top bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

@if(!auth()->user()->isBranchScoped() && auth()->user()->hasPermission(['branches.manage', 'devices.edit']))
<!-- 7. Transfer Branch Modal -->
<div class="modal fade" id="transferBranchModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <form action="{{ route('devices.branch', $device->id) }}" method="POST">
                @csrf
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold text-dark"><i class="bi bi-building text-teal me-2"></i>Mutasi / Penempatan Cabang Perangkat</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <p class="text-secondary small mb-3">
                        Pindahkan pengelolaan perangkat ini ke cabang lain. Admin cabang yang dipilih akan memiliki akses penuh atas perangkat ini.
                    </p>
                    <div class="mb-3">
                        <label for="branch_id" class="form-label small fw-semibold">Pilih Cabang Tujuan</label>
                        <select name="branch_id" id="branch_id" class="form-select">
                            <option value="" {{ !$device->branch_id ? 'selected' : '' }}>
                                🏢 Pusat / Tanpa Cabang Spesifik
                            </option>
                            @foreach($branches as $b)
                            <option value="{{ $b->id }}" {{ $device->branch_id == $b->id ? 'selected' : '' }}>
                                📍 {{ $b->name }} ({{ $b->code }})
                            </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-top bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm">Simpan Cabang</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection
