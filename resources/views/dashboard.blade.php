@extends('layouts.app')

@section('title', 'Dashboard Overview')
@section('page_title', 'Dashboard Overview')

@section('content')
@if($offlineAlertCount > 0)
<!-- Executive Offline Early Warning Banner -->
<div class="card card-mdm border-0 mb-4 overflow-hidden shadow-sm" style="background: linear-gradient(to right, #FFFFFF, #FFFDF8); border-left: 5px solid #F59E0B !important;">
    <div class="card-body p-3 p-md-4">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
            <div class="d-flex align-items-center gap-3">
                <!-- Prominent Amber Gradient Icon Box with crisp White Icon -->
                <div class="d-flex align-items-center justify-content-center flex-shrink-0 text-white shadow-sm" 
                     style="width: 52px; height: 52px; border-radius: 14px; background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);">
                    <i class="bi bi-shield-exclamation fs-3"></i>
                </div>
                
                <div>
                    <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                        <span class="badge px-2 py-1 rounded-pill fw-semibold text-uppercase font-mono" style="background-color: #FEF3C7; color: #92400E; font-size: 10px; letter-spacing: 0.5px;">
                            <i class="bi bi-broadcast me-1"></i>Early Warning System
                        </span>
                        <span class="text-secondary small">&bull;</span>
                        <span class="text-secondary small">Perangkat Tidak Lapor Status</span>
                    </div>

                    <h5 class="fw-bold text-dark mb-1 d-flex align-items-center gap-2 flex-wrap">
                        <span>Peringatan Operasional:</span>
                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle font-mono px-2 py-1 fs-6">
                            {{ $offlineAlertCount }} Perangkat Offline (>24 Jam)
                        </span>
                    </h5>
                    <p class="text-secondary small mb-0 mt-1">
                        Perangkat cicilan aktif belum terhubung ke server. Lakukan tindak lanjut melalui WhatsApp atau verifikasi kontak.
                    </p>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('devices.offline-alerts') }}" 
                   class="btn btn-sm px-3 py-2 fw-semibold d-inline-flex align-items-center gap-2 text-white shadow-sm"
                   style="background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%); border: none; border-radius: 8px;">
                    <i class="bi bi-eye"></i>
                    <span>Tinjau Perangkat Offline</span>
                    <i class="bi bi-arrow-right"></i>
                </a>
            </div>
        </div>
    </div>
</div>
@endif

<!-- Metric Cards -->
<div class="row g-3 mb-4">
    <!-- Metric 1: Total Perangkat -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card card-mdm border-0 h-100 p-3">
            <div class="d-flex align-items-center gap-3">
                <div class="metric-icon-box bg-teal-subtle">
                    <i class="bi bi-phone-fill fs-4"></i>
                </div>
                <div>
                    <span class="text-secondary small text-uppercase fw-semibold" style="letter-spacing: 0.5px; font-size: 11px;">Total Perangkat</span>
                    <h3 class="fw-bold mb-0 text-dark">{{ number_format($totalDevices) }}</h3>
                </div>
            </div>
        </div>
    </div>

    <!-- Metric 2: Perangkat Aktif -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card card-mdm border-0 h-100 p-3">
            <div class="d-flex align-items-center gap-3">
                <div class="metric-icon-box" style="background-color: #ECFDF5; color: #10B981;">
                    <i class="bi bi-shield-check fs-4"></i>
                </div>
                <div>
                    <span class="text-secondary small text-uppercase fw-semibold" style="letter-spacing: 0.5px; font-size: 11px;">Aktif / Compliant</span>
                    <h3 class="fw-bold mb-0 text-dark">{{ number_format($activeDevices) }}</h3>
                </div>
            </div>
        </div>
    </div>

    <!-- Metric 3: Mode Hilang / Lock -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card card-mdm border-0 h-100 p-3">
            <div class="d-flex align-items-center gap-3">
                <div class="metric-icon-box" style="background-color: #FFE4E6; color: #E11D48;">
                    <i class="bi bi-lock-fill fs-4"></i>
                </div>
                <div>
                    <span class="text-secondary small text-uppercase fw-semibold" style="letter-spacing: 0.5px; font-size: 11px;">Mode Hilang (Lost)</span>
                    <h3 class="fw-bold mb-0 text-dark">{{ number_format($lostModeDevices) }}</h3>
                </div>
            </div>
        </div>
    </div>

    <!-- Metric 4: Total Aplikasi -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card card-mdm border-0 h-100 p-3">
            <div class="d-flex align-items-center gap-3">
                <div class="metric-icon-box" style="background-color: #F0F9FF; color: #0284C7;">
                    <i class="bi bi-google-play fs-4"></i>
                </div>
                <div>
                    <span class="text-secondary small text-uppercase fw-semibold" style="letter-spacing: 0.5px; font-size: 11px;">Katalog Aplikasi</span>
                    <h3 class="fw-bold mb-0 text-dark">{{ number_format($totalApps) }}</h3>
                </div>
            </div>
        </div>
    </div>
</div>

@if($securityAttemptCount > 0)
<!-- Security & Tamper Attempt Detection Panel (Branch-Scoped) -->
<div class="card card-mdm border-0 overflow-hidden mb-4 shadow-sm" style="border-left: 5px solid #DC2626 !important;">
    <div class="card-header bg-white py-3 px-4 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2" style="background: linear-gradient(to right, #FFF5F5, #FFFFFF);">
        <div class="d-flex align-items-center gap-3">
            <div class="d-flex align-items-center justify-content-center flex-shrink-0 text-white shadow-sm"
                 style="width: 42px; height: 42px; border-radius: 12px; background: linear-gradient(135deg, #EF4444 0%, #B91C1C 100%);">
                <i class="bi bi-shield-fill-exclamation fs-5"></i>
            </div>
            <div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <h6 class="fw-bold mb-0 text-dark">Deteksi Upaya Percobaan &amp; Peringatan Keamanan</h6>
                    <span class="badge bg-danger text-white font-mono" style="font-size: 11px;">
                        {{ $securityAttemptCount }} Perangkat Terdeteksi
                    </span>
                </div>
                <span class="text-secondary small">
                    Indikasi percobaan Recovery Mode / restart paksa, SIM dicabut, atau offline mendadak saat baterai tinggi (7 hari terakhir).
                </span>
            </div>
        </div>
    </div>

    <div class="list-group list-group-flush">
        @foreach($securityAttemptDevices as $item)
            @php
                $dev = $item->device;
                $log = $item->latest_log;
                $logTime = $item->occurred_at ? $item->occurred_at->copy()->timezone('Asia/Jakarta') : null;
                $waPhone = $dev->preferred_whatsapp_number;
            @endphp
            <div class="list-group-item px-4 py-3">
                <div class="d-flex flex-column flex-md-row align-items-start align-items-md-center justify-content-between gap-3">
                    <div class="d-flex align-items-start gap-3 flex-grow-1 min-w-0">
                        <div class="rounded-circle bg-danger text-white d-flex align-items-center justify-content-center flex-shrink-0 mt-1" style="width: 36px; height: 36px; font-size: 15px;">
                            <i class="bi {{ $log->icon_class }}"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <a href="{{ route('devices.show', $dev->id) }}#device-activity-log" class="fw-bold text-dark text-decoration-none">
                                    {{ $dev->owner->nama ?? 'Belum Ditautkan' }}
                                </a>
                                <span class="badge bg-light text-secondary border font-mono" style="font-size: 10.5px;">
                                    {{ $dev->human_model_name }}
                                </span>
                                @if(!auth()->user()->isBranchScoped() && $dev->branch)
                                    <span class="badge bg-teal-subtle text-teal border border-teal-subtle" style="font-size: 10.5px;">
                                        <i class="bi bi-building me-1"></i>{{ $dev->branch->name }}
                                    </span>
                                @endif
                                @if($item->alert_count > 1)
                                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle font-mono" style="font-size: 10px;">
                                        {{ $item->alert_count }}x Peringatan
                                    </span>
                                @endif
                            </div>

                            <div class="fw-semibold text-danger mt-1" style="font-size: 13px;">
                                {{ $log->title }}
                            </div>

                            @if($log->description)
                                <div class="text-secondary small mt-0.5" style="font-size: 12px;">
                                    {{ $log->description }}
                                </div>
                            @endif

                            @if($logTime)
                                <div class="text-muted font-mono mt-1" style="font-size: 11px;">
                                    <i class="bi bi-clock me-1"></i>Terdeteksi: {{ $logTime->format('d M Y, H:i') }} WIB ({{ $logTime->diffForHumans() }})
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-2 flex-shrink-0">
                        @if($waPhone)
                            <a href="https://wa.me/{{ $waPhone }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-success d-inline-flex align-items-center gap-1" title="Hubungi Nasabah via WhatsApp">
                                <i class="bi bi-whatsapp"></i>
                                <span>WA</span>
                            </a>
                        @endif
                        <a href="{{ route('devices.show', $dev->id) }}#device-activity-log" class="btn btn-sm btn-danger d-inline-flex align-items-center gap-1">
                            <i class="bi bi-activity"></i>
                            <span>Lihat Log</span>
                        </a>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endif

<!-- Enrollment Chart & Data Reconciliation Card -->
<div class="card card-mdm border-0 overflow-hidden mb-4">
    <div class="card-header bg-white py-3 px-4 d-flex align-items-center justify-content-between border-bottom flex-wrap gap-2">
        <div>
            <h5 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2">
                <i class="bi bi-bar-chart-steps text-teal"></i>
                <span>Grafik Enrollment & Cek Kesesuaian Data</span>
                @if($enrollmentDate === now()->toDateString())
                    <span class="badge bg-teal-subtle text-teal border border-teal-subtle small" style="font-size: 11px;">Hari Ini</span>
                @else
                    <span class="badge bg-light text-secondary border font-mono small" style="font-size: 11px;">{{ \Carbon\Carbon::parse($enrollmentDate)->translatedFormat('d M Y') }}</span>
                @endif
            </h5>
            <span class="text-secondary small">Memantau jumlah perangkat yang di-enroll beserta pemeriksaan kelengkapan data pemiliknya</span>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            <!-- Mode Switcher: Per Jam (Hari Ini) vs Tren 7 Hari -->
            <div class="btn-group btn-group-sm" role="group" aria-label="Mode Grafik">
                <button type="button" class="btn btn-outline-teal active" id="btnChartHourly">
                    <i class="bi bi-clock me-1"></i>Per Jam
                </button>
                <button type="button" class="btn btn-outline-teal" id="btnChartDaily">
                    <i class="bi bi-calendar-week me-1"></i>7 Hari Terakhir
                </button>
            </div>

            <!-- Date Selector -->
            <form method="GET" action="{{ route('dashboard') }}" class="d-flex align-items-center gap-1 m-0">
                @if(!empty($selectedBranchId))
                    <input type="hidden" name="branch_id" value="{{ $selectedBranchId }}">
                @endif
                <input type="date" name="enrollment_date" class="form-control form-control-sm font-mono" value="{{ $enrollmentDate }}" max="{{ now()->toDateString() }}" onchange="this.form.submit()" title="Pilih Tanggal Pengecekan Enrollment">
                @if($enrollmentDate !== now()->toDateString())
                    <a href="{{ route('dashboard', !empty($selectedBranchId) ? ['branch_id' => $selectedBranchId] : []) }}" class="btn btn-sm btn-outline-secondary" title="Kembali ke Hari Ini">
                        Hari Ini
                    </a>
                @endif
            </form>
        </div>
    </div>

    <div class="card-body p-4">
        <div class="row g-4 align-items-stretch">
            <!-- Left Column: Interactive Chart -->
            <div class="col-12 col-lg-8">
                <div class="p-3 bg-light bg-opacity-50 rounded-3 border h-100 d-flex flex-column justify-content-between">
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2 px-1">
                        <span class="small fw-semibold text-secondary" id="chartSubtitle">
                            Distribusi Jam Enrollment ({{ \Carbon\Carbon::parse($enrollmentDate)->translatedFormat('d F Y') }})
                        </span>
                        <div class="d-flex align-items-center gap-3 small">
                            <span class="d-inline-flex align-items-center gap-1 text-dark">
                                <span class="rounded-circle d-inline-block" style="width: 10px; height: 10px; background-color: #0D9488;"></span>
                                Data Sesuai (Ada Pemilik)
                            </span>
                            <span class="d-inline-flex align-items-center gap-1 text-dark">
                                <span class="rounded-circle d-inline-block" style="width: 10px; height: 10px; background-color: #F59E0B;"></span>
                                Belum Ditautkan
                            </span>
                        </div>
                    </div>

                    <div style="position: relative; height: 240px; width: 100%;">
                        <canvas id="enrollmentTodayChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Right Column: Data Consistency & Reconciliation Summary -->
            <div class="col-12 col-lg-4">
                <div class="p-3 bg-light bg-opacity-50 rounded-3 border h-100 d-flex flex-column justify-content-between">
                    <div>
                        <h6 class="fw-bold text-dark mb-3 d-flex align-items-center gap-2">
                            <i class="bi bi-clipboard2-check text-teal fs-5"></i>
                            <span>Ringkasan Kesesuaian Data</span>
                        </h6>

                        <!-- Today's Enrollment Reconciliation Box -->
                        <div class="bg-white p-3 rounded-3 border mb-3">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="text-secondary small fw-semibold">
                                    Enrollment {{ $enrollmentDate === now()->toDateString() ? 'Hari Ini' : \Carbon\Carbon::parse($enrollmentDate)->translatedFormat('d M Y') }}
                                </span>
                                <span class="badge bg-teal text-white font-mono">{{ $todayTotalCount }} Perangkat</span>
                            </div>

                            <div class="row g-2 text-center mt-1">
                                <div class="col-6">
                                    <div class="p-2 rounded-2 border" style="background-color: #ECFDF5;">
                                        <div class="fw-bold fs-5" style="color: #059669;">{{ $todayMatchedCount }}</div>
                                        <span class="text-secondary d-block" style="font-size: 11px;">Sudah Ada Pemilik</span>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="p-2 rounded-2 border" style="background-color: {{ $todayUnassignedCount > 0 ? '#FFFBEB' : '#F8FAFC' }};">
                                        <div class="fw-bold fs-5" style="color: {{ $todayUnassignedCount > 0 ? '#D97706' : '#64748B' }};">{{ $todayUnassignedCount }}</div>
                                        <span class="text-secondary d-block" style="font-size: 11px;">Belum Ditautkan</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Total Active Fleet Consistency Box -->
                        @php
                            $overallPercentage = $totalDevices > 0 ? round(($overallMatchedDevices / $totalDevices) * 100) : 100;
                        @endphp
                        <div class="bg-white p-3 rounded-3 border">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <span class="text-secondary small fw-semibold">Kesesuaian Total Perangkat Aktif</span>
                                <span class="fw-bold small {{ $overallUnassignedDevices === 0 ? 'text-success' : 'text-warning' }}">
                                    {{ $overallPercentage }}% Sesuai
                                </span>
                            </div>

                            <div class="progress mb-2" style="height: 8px;">
                                <div class="progress-bar bg-teal" role="progressbar" style="width: {{ $overallPercentage }}%" aria-valuenow="{{ $overallPercentage }}" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>

                            <div class="d-flex align-items-center justify-content-between text-secondary" style="font-size: 11.5px;">
                                <span><strong class="text-dark">{{ $overallMatchedDevices }}</strong> Lengkap</span>
                                <span>•</span>
                                <span><strong class="text-dark">{{ $overallUnassignedDevices }}</strong> Belum Ada Pemilik</span>
                                <span>•</span>
                                <span>Total <strong class="text-dark">{{ $totalDevices }}</strong></span>
                            </div>
                        </div>
                    </div>

                    <!-- Reconciliation Status Alert -->
                    <div class="mt-3">
                        @if($overallUnassignedDevices === 0 && $totalDevices > 0)
                            <div class="alert border-0 rounded-3 p-2 px-3 mb-0 d-flex align-items-center gap-2" style="background-color: #ECFDF5; color: #065F46; font-size: 12px;">
                                <i class="bi bi-check-circle-fill fs-6 text-success"></i>
                                <span><strong>Data Sesuai 100%:</strong> Seluruh perangkat aktif telah memiliki data pemilik.</span>
                            </div>
                        @elseif($overallUnassignedDevices > 0)
                            <div class="alert border-0 rounded-3 p-2 px-3 mb-0 d-flex align-items-center justify-content-between gap-2" style="background-color: #FFFBEB; color: #92400E; font-size: 12px;">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-exclamation-triangle-fill fs-6 text-warning"></i>
                                    <span>Ada <strong>{{ $overallUnassignedDevices }} perangkat</strong> belum ditautkan ke pemilik.</span>
                                </div>
                                <a href="{{ route('devices.index') }}" class="btn btn-sm btn-warning py-0 px-2 fw-semibold" style="font-size: 11px;">Cek</a>
                            </div>
                        @else
                            <div class="alert alert-light border rounded-3 p-2 px-3 mb-0 small text-secondary">
                                Belum ada perangkat aktif pada filter ini.
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Main Fleet Table -->
<div class="card card-mdm border-0 mb-4">
    <div class="card-header bg-white py-3 px-4 d-flex align-items-center justify-content-between border-bottom flex-wrap gap-2 rounded-top-3">
        <div>
            <h5 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2">
                <span>Daftar Perangkat Aktif Terbaru</span>
                @if(!empty($currentBranch))
                    <span class="badge bg-teal-subtle text-teal border border-teal-subtle small fw-semibold" style="font-size: 11px;">
                        <i class="bi bi-geo-alt-fill me-1"></i>{{ $currentBranch->name }}
                    </span>
                @endif
            </h5>
            <span class="text-secondary small">Menampilkan perangkat aktif yang baru didaftarkan atau diperbarui</span>
        </div>
        <div class="d-flex align-items-center gap-2">
            @if(!auth()->user()->isBranchScoped() && isset($branches) && $branches->count() > 0)
            <form method="GET" action="{{ route('dashboard') }}" class="m-0">
                <select name="branch_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">Semua Cabang (Pusat)</option>
                    @foreach($branches as $b)
                    <option value="{{ $b->id }}" {{ ($selectedBranchId ?? '') == $b->id ? 'selected' : '' }}>
                        {{ $b->name }}
                    </option>
                    @endforeach
                </select>
            </form>
            @endif
            <a href="{{ route('devices.index', !empty($selectedBranchId) ? ['branch_id' => $selectedBranchId] : []) }}" class="btn btn-sm btn-outline-secondary">
                <span>Lihat Semua</span>
                <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-tosca">
                <tr>
                    <th scope="col" class="ps-4">No</th>
                    <th scope="col">ID Anggota</th>
                    <th scope="col">Pemilik Perangkat</th>
                    <th scope="col">Tipe Perangkat</th>
                    <th scope="col">Policy Aktif</th>
                    <th scope="col">Status AMAPI</th>
                    <th scope="col">Device ID (Resource)</th>
                    <th scope="col" class="text-end pe-4">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recentDevices as $index => $device)
                <tr>
                    <td class="ps-4 text-secondary small">{{ $index + 1 }}</td>
                    <td>
                        @if($device->owner && $device->owner->id_anggota)
                            <span class="font-mono fw-semibold text-dark">{{ $device->owner->id_anggota }}</span>
                        @else
                            <span class="text-muted small">Belum ada</span>
                        @endif
                    </td>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            @if($device->state === 'DELETED')
                                <span class="status-indicator-dot deleted" title="Perangkat Dihapus / Unenrolled"></span>
                            @elseif($device->is_online)
                                <span class="status-indicator-dot online" title="Status: Online (Terhubung Aktif)"></span>
                            @else
                                <span class="status-indicator-dot offline" title="Status: Offline (Tidak Terhubung)"></span>
                            @endif
                            <div class="fw-semibold text-dark">{{ $device->owner->nama ?? 'Belum Ditautkan' }}</div>
                        </div>
                        <div class="d-flex align-items-center gap-1 flex-wrap mt-1">
                            @if($device->branch)
                                <span class="badge bg-teal-subtle text-teal border border-teal-subtle" style="font-size: 10.5px;">
                                    <i class="bi bi-geo-alt-fill me-1"></i>{{ $device->branch->name }}
                                </span>
                            @endif
                            @if($device->owner && $device->owner->telepon)
                                @if($device->branch)
                                    <span class="text-muted small">•</span>
                                @endif
                                <span class="text-muted small font-mono">{{ $device->owner->telepon }}</span>
                            @endif
                        </div>
                    </td>
                    <td>
                        <div class="fw-semibold text-dark">{{ $device->human_model_name }}</div>
                        <span class="text-muted small font-mono">{{ $device->hardware_model ?? '-' }}</span>
                    </td>
                    <td>
                        <span class="badge-policy">
                            <i class="bi bi-shield-check me-1 text-teal"></i>
                            {{ $device->policy ? $device->policy->name : ($device->policy_id ?? 'default') }}
                        </span>
                    </td>
                    <td>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            @if($device->state === 'ACTIVE')
                                <span class="badge badge-compliant d-inline-flex align-items-center gap-1">
                                    <i class="bi bi-check-circle-fill"></i> ACTIVE
                                </span>
                            @elseif($device->state === 'PROVISIONING')
                                <span class="badge badge-pending-custom d-inline-flex align-items-center gap-1">
                                    <i class="bi bi-clock-history"></i> PROVISIONING
                                </span>
                            @else
                                <span class="badge badge-warning-custom d-inline-flex align-items-center gap-1">
                                    <i class="bi bi-exclamation-circle"></i> {{ $device->state }}
                                </span>
                            @endif

                            @if($device->battery_level !== null)
                                <span class="small text-dark fw-medium" title="Level Baterai Terakhir Dilaporkan ({{ $device->battery_level }}%)">
                                    <i class="bi {{ $device->battery_icon }} {{ $device->battery_color_class }}"></i> {{ $device->battery_level }}%
                                </span>
                            @endif

                            @if($device->network_status)
                                @php $net = $device->network_status; @endphp
                                <span class="badge {{ $net['internet_available'] ? 'bg-primary bg-opacity-10 text-primary border border-primary-subtle' : 'bg-danger bg-opacity-10 text-danger border border-danger-subtle' }}"
                                      style="font-size: 10px;"
                                      title="Jaringan: {{ $net['active_network_label'] }} | Wi-Fi: {{ $net['wifi_enabled'] === null ? '-' : ($net['wifi_enabled'] ? 'ON' : 'OFF') }} | Data Seluler: {{ $net['mobile_data_enabled'] === null ? '-' : ($net['mobile_data_enabled'] ? 'ON' : 'OFF') }}">
                                    <i class="bi {{ $net['active_network_icon'] }}"></i> {{ $net['short_badge_label'] }}
                                </span>
                            @endif
                        </div>
                        <div class="small font-mono mt-1 d-flex align-items-center gap-1" style="font-size: 11px;">
                            @if($device->is_online)
                                <span class="text-success fw-bold"><i class="bi bi-broadcast me-1"></i>Online</span>
                            @else
                                <span class="text-danger fw-bold"><i class="bi bi-dash-circle me-1"></i>Offline</span>
                            @endif
                            <span class="text-muted">•</span>
                            @if($device->last_status_report)
                                <span class="text-secondary"><i class="bi bi-clock me-1"></i>{{ $device->last_status_report->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB</span>
                            @else
                                <span class="text-muted">Belum Pernah Lapor</span>
                            @endif
                        </div>
                    </td>
                    <td>
                        <span class="amapi-path text-muted" title="{{ $device->device_id }}">
                            .../{{ substr($device->device_id, -16) }}
                        </span>
                    </td>
                    <td class="text-end pe-4">
                        <div class="dropdown">
                            <button class="btn btn-sm btn-light border dropdown-toggle d-inline-flex align-items-center gap-1" type="button" data-bs-toggle="dropdown" data-bs-strategy="fixed" aria-expanded="false">
                                <i class="bi bi-gear-fill text-secondary"></i>
                                <span>Kelola</span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow border py-1" style="min-width: 200px; z-index: 1060;">
                                <li>
                                    <a class="dropdown-item py-2 d-flex align-items-center gap-2 text-dark" href="{{ route('devices.show', $device->id) }}">
                                        <i class="bi bi-info-circle-fill text-teal"></i>
                                        <span>Detail & Kontrol Penuh</span>
                                    </a>
                                </li>
                                @if(auth()->user()->hasPermission('devices.command'))
                                <li><hr class="dropdown-divider my-1"></li>
                                <li>
                                    <form action="{{ route('devices.command', $device->id) }}" method="POST" class="m-0" onsubmit="return confirm('Reboot perangkat {{ $device->owner->nama ?? $device->human_model_name }} secara remote?')">
                                        @csrf
                                        <input type="hidden" name="command_type" value="REBOOT">
                                        <button type="submit" class="dropdown-item py-2 d-flex align-items-center gap-2 text-dark">
                                            <i class="bi bi-arrow-clockwise text-primary"></i>
                                            <span>Reboot Perangkat</span>
                                        </button>
                                    </form>
                                </li>
                                @endif
                            </ul>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="text-center py-5 text-secondary">
                        <i class="bi bi-phone text-muted fs-1 d-block mb-2"></i>
                        Belum ada data perangkat yang tersimpan. Klik tombol <strong>Sync AMAPI</strong> di atas untuk sinkronisasi.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const ctx = document.getElementById('enrollmentTodayChart');
    if (!ctx) return;

    const hourlyData = {
        labels: @json($hourlyLabels),
        matched: @json($hourlyMatched),
        unassigned: @json($hourlyUnassigned),
        subtitle: 'Distribusi Jam Enrollment ({{ \Carbon\Carbon::parse($enrollmentDate)->translatedFormat("d F Y") }})'
    };

    const dailyData = {
        labels: @json($dailyLabels),
        matched: @json($dailyMatched),
        unassigned: @json($dailyUnassigned),
        subtitle: 'Tren Enrollment 7 Hari Terakhir (s/d {{ \Carbon\Carbon::parse($enrollmentDate)->translatedFormat("d M Y") }})'
    };

    const chartInstance = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: hourlyData.labels,
            datasets: [
                {
                    label: 'Data Sesuai (Ada Pemilik)',
                    data: hourlyData.matched,
                    backgroundColor: '#0D9488',
                    borderRadius: 4,
                    maxBarThickness: 28
                },
                {
                    label: 'Belum Ditautkan',
                    data: hourlyData.unassigned,
                    backgroundColor: '#F59E0B',
                    borderRadius: 4,
                    maxBarThickness: 28
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                mode: 'index',
                intersect: false
            },
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        footer: function (tooltipItems) {
                            let total = 0;
                            tooltipItems.forEach(function (item) {
                                total += item.parsed.y;
                            });
                            return 'Total Enroll: ' + total + ' Perangkat';
                        }
                    }
                }
            },
            scales: {
                x: {
                    stacked: true,
                    grid: {
                        display: false
                    },
                    ticks: {
                        font: {
                            size: 11
                        },
                        maxRotation: 0,
                        autoSkip: true,
                        maxTicksLimit: 12
                    }
                },
                y: {
                    stacked: true,
                    beginAtZero: true,
                    ticks: {
                        precision: 0,
                        stepSize: 1,
                        font: {
                            size: 11
                        }
                    },
                    grid: {
                        color: 'rgba(148, 163, 184, 0.15)'
                    }
                }
            }
        }
    });

    const btnHourly = document.getElementById('btnChartHourly');
    const btnDaily = document.getElementById('btnChartDaily');
    const subtitleEl = document.getElementById('chartSubtitle');

    function switchChartMode(source) {
        chartInstance.data.labels = source.labels;
        chartInstance.data.datasets[0].data = source.matched;
        chartInstance.data.datasets[1].data = source.unassigned;
        chartInstance.update();
        if (subtitleEl) {
            subtitleEl.textContent = source.subtitle;
        }
    }

    if (btnHourly && btnDaily) {
        btnHourly.addEventListener('click', function () {
            btnHourly.classList.add('active');
            btnDaily.classList.remove('active');
            switchChartMode(hourlyData);
        });

        btnDaily.addEventListener('click', function () {
            btnDaily.classList.add('active');
            btnHourly.classList.remove('active');
            switchChartMode(dailyData);
        });
    }
});
</script>
@endpush
@endsection
