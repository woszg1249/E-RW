@extends('layouts.app')

@section('title', 'Portal IoT & Manajemen Device Multifungsi')
@section('page_title', $user->isAdmin() ? 'Portal IoT, Device & Fungsi Multifungsi' : 'Portal IoT & Status e-KTP Saya')

@section('content')
@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show rounded-3 mb-4" role="alert">
        <i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif
@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show rounded-3 mb-4" role="alert">
        <i class="fa-solid fa-triangle-exclamation me-2"></i>{{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif
@if($errors->any())
    <div class="alert alert-danger alert-dismissible fade show rounded-3 mb-4" role="alert">
        <ul class="mb-0 small">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

@if($user->isAdmin())
<!-- Navigasi Tab Khusus Admin -->
<ul class="nav nav-pills gap-2 mb-4" id="iotAdminTabs" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active rounded-pill fw-semibold px-4" id="tab-monitor-btn" data-bs-toggle="pill" data-bs-target="#tabMonitor" type="button" role="tab">
            <i class="fa-solid fa-rss me-1"></i> Pemindai &amp; Kartu e-KTP
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link rounded-pill fw-semibold px-4" id="tab-devices-btn" data-bs-toggle="pill" data-bs-target="#tabDevices" type="button" role="tab">
            <i class="fa-solid fa-microchip me-1"></i> Pendataan Device ({{ $devices->count() }})
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link rounded-pill fw-semibold px-4" id="tab-functions-btn" data-bs-toggle="pill" data-bs-target="#tabFunctions" type="button" role="tab">
            <i class="fa-solid fa-sliders me-1"></i> Pendataan Fungsi ({{ $functions->count() }})
        </button>
    </li>
</ul>
@endif

<div class="tab-content" id="iotAdminTabContent">
    <!-- TAB 1: PEMINDAI REAL-TIME & KARTU e-KTP -->
    <div class="tab-pane fade show active" id="tabMonitor" role="tabpanel">
        <div class="row g-4">
            <!-- Kolom Kiri: Status Perangkat & Live Scanner -->
            <div class="col-lg-5">
                <div class="card-custom p-4 bg-white mb-4">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <h6 class="fw-bold mb-0"><i class="fa-solid fa-microchip text-success me-2"></i>Status Alat ESP32</h6>
                        <span id="badgeDeviceStatus" class="badge {{ $deviceOnline ? 'bg-success' : 'bg-secondary' }} rounded-pill px-3 py-2">
                            <i class="fa-solid fa-circle me-1" style="font-size: 0.6rem;"></i>
                            <span id="txtDeviceStatus">{{ $deviceOnline ? 'ESP32 ONLINE' : 'STANDBY / OFFLINE' }}</span>
                        </span>
                    </div>
                    <div class="bg-light rounded-3 p-3 small">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Device ID Terakhir:</span>
                            <span id="txtDeviceId" class="fw-bold font-monospace">{{ $deviceInfo['device_id'] ?? '-' }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">IP Lokal ESP32:</span>
                            <span id="txtDeviceIp" class="fw-bold font-monospace">{{ $deviceInfo['ip'] ?? '-' }}</span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Akun Login Saat Ini:</span>
                            <span class="fw-bold text-success">{{ $user->nama }} ({{ $user->role }})</span>
                        </div>
                    </div>

                    <div class="mt-3 pt-3 border-top">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="small fw-semibold text-muted">Status e-KTP Anda:</span>
                            @if($user->rfid_uid)
                                <span class="badge bg-success bg-opacity-10 text-success border border-success font-monospace">{{ $user->rfid_uid }}</span>
                            @else
                                <span class="badge bg-warning bg-opacity-10 text-warning border border-warning">Belum Terdaftar</span>
                            @endif
                        </div>
                        @if($user->isAdmin())
                        <div class="form-check form-switch mt-2">
                            <input class="form-check-input" type="checkbox" id="toggleAutoPair">
                            <label class="form-check-label small fw-semibold" for="toggleAutoPair">
                                Mode Auto-Daftar ke Akun Saya saat kartu ditempel
                            </label>
                        </div>
                        @endif
                    </div>
                </div>

                <!-- Live Card Detector -->
                <div class="card-custom p-4 bg-white">
                    <h6 class="fw-bold mb-3"><i class="fa-solid fa-rss text-primary me-2"></i>Pemindai Kartu Real-Time</h6>
                    <div id="liveWaitingBox" class="alert alert-primary border-primary border-opacity-25 text-center py-4 mb-0">
                        <div class="spinner-grow text-primary mb-2" role="status"></div>
                        <div class="fw-bold text-primary">Menunggu Tap Kartu e-KTP di ESP32...</div>
                        <p class="text-muted small mb-0 mt-1">Tempelkan kartu e-KTP ke sensor RC-522. Data muncul otomatis dalam 1–2 detik.</p>
                    </div>

                    <div id="liveResultBox" class="d-none">
                        <div id="liveResultAlert" class="alert rounded-3 mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span id="liveScanFungsi" class="badge bg-primary">MODE: -</span>
                                <span id="liveScanTime" class="badge bg-dark font-monospace">-</span>
                            </div>
                            <div id="liveScanUid" class="fs-4 fw-bold font-monospace mb-2">-</div>
                            <div id="liveScanOwner" class="small fw-semibold">-</div>
                        </div>

                        @if($user->isAdmin())
                        <div id="actionUnregistered" class="d-none">
                            <button type="button" id="btnPairSelf" class="btn btn-success w-100 rounded-pill fw-bold mb-2">
                                <i class="fa-solid fa-id-card me-1"></i> Daftarkan ke Akun Saya ({{ $user->nama }})
                            </button>
                            <div class="border-top pt-3 mt-2">
                                <label class="form-label small fw-bold text-muted">Atau Daftarkan ke Warga Lain (Admin):</label>
                                <div class="input-group input-group-sm">
                                    <select id="selectWargaAdmin" class="form-select">
                                        <option value="">-- Pilih Warga --</option>
                                        @foreach($wargaList as $w)
                                            <option value="{{ $w->id }}">{{ $w->nama }} (RT {{ $w->rt }} - {{ $w->nik }})</option>
                                        @endforeach
                                    </select>
                                    <button type="button" id="btnPairAdmin" class="btn btn-primary fw-bold">Daftarkan</button>
                                </div>
                            </div>
                        </div>
                        @endif

                        <div id="liveActionFeedback" class="small mt-2"></div>
                    </div>
                </div>
            </div>

            <!-- Kolom Kanan: CRUD Kartu Terdaftar + Riwayat Tap -->
            <div class="col-lg-7">
                <!-- CRUD Kartu Terdaftar -->
                <div class="card-custom p-4 bg-white mb-4">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <div>
                            <h6 class="fw-bold mb-0"><i class="fa-solid fa-address-card text-primary me-2"></i>Data Kartu e-KTP Terdaftar</h6>
                            <small class="text-muted">Kartu yang memiliki hak akses Portal Perumahan &amp; Bank Warga</small>
                        </div>
                        @if($user->isAdmin())
                        <button type="button" class="btn btn-primary-custom btn-sm rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#modalTambahKartu">
                            <i class="fa-solid fa-plus me-1"></i> Tambah Kartu
                        </button>
                        @endif
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle small mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Pemilik</th>
                                    <th>UID e-KTP</th>
                                    <th>Akses Portal</th>
                                    @if($user->isAdmin())
                                    <th class="text-end">Aksi</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($registeredCards as $card)
                                    <tr>
                                        <td>
                                            <div class="fw-bold text-dark">{{ $card->nama }}</div>
                                            <div class="text-muted" style="font-size: 0.75rem;">NIK: {{ $card->nik ?? '-' }} • RT {{ $card->rt ?? '06' }}/RW {{ $card->rw ?? '19' }}</div>
                                        </td>
                                        <td><span class="badge bg-dark font-monospace fs-6">{{ $card->rfid_uid }}</span></td>
                                        <td><span class="badge bg-success bg-opacity-10 text-success border border-success">AKTIF</span></td>
                                        @if($user->isAdmin())
                                        <td class="text-end">
                                            <button type="button"
                                                    class="btn btn-outline-primary btn-sm rounded-pill px-2 py-1 me-1 btn-edit-kartu"
                                                    data-id="{{ $card->id }}"
                                                    data-nama="{{ $card->nama }}"
                                                    data-uid="{{ $card->rfid_uid }}"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#modalEditKartu">
                                                <i class="fa-solid fa-pen"></i> Edit
                                            </button>
                                            <form action="{{ route('portal-iot.cards.destroy', $card->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus/nonaktifkan kartu e-KTP milik {{ $card->nama }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-2 py-1">
                                                    <i class="fa-solid fa-trash"></i> Hapus
                                                </button>
                                            </form>
                                        </td>
                                        @endif
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ $user->isAdmin() ? 4 : 3 }}" class="text-center text-muted py-4">
                                            Belum ada kartu e-KTP yang terdaftar.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Tabel Log Real-Time -->
                <div class="card-custom p-4 bg-white">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div>
                            <h6 class="fw-bold mb-0"><i class="fa-solid fa-clock-rotate-left text-success me-2"></i>Riwayat Tap &amp; Aktivitas Alat (Real-Time)</h6>
                            <small class="text-muted">Otomatis diperbarui setiap 2 detik dari sensor ESP32</small>
                        </div>
                        <span class="badge bg-light text-dark border"><i class="fa-solid fa-rotate me-1 fa-spin"></i> Live</span>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle small mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Waktu</th>
                                    <th>UID e-KTP</th>
                                    <th>Warga</th>
                                    <th>Device &amp; Fungsi</th>
                                    <th>Status</th>
                                    <th class="text-end">Hapus</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyRecentScans">
                                @forelse($recentScans as $s)
                                    <tr>
                                        <td class="text-muted">{{ $s['waktu'] }}</td>
                                        <td class="font-monospace fw-bold">{{ $s['rfid_uid'] }}</td>
                                        <td>
                                            @if($s['nama'])
                                                <div class="fw-semibold text-dark">{{ $s['nama'] }}</div>
                                                <div class="text-muted" style="font-size: 0.72rem;">{{ $s['rt_rw'] }}</div>
                                            @else
                                                <span class="text-muted fst-italic">Belum terdaftar</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="font-monospace">{{ $s['device_id'] }}</div>
                                            <span class="badge bg-light text-primary border" style="font-size: 0.68rem;">{{ $s['kode_fungsi'] ?? '-' }}</span>
                                        </td>
                                        <td>
                                            @if($s['status'] === 'processed')
                                                <span class="badge bg-success bg-opacity-10 text-success border border-success">DIIZINKAN</span>
                                            @else
                                                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger">DITOLAK</span>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            @if($user->isAdmin() || ($s['id_user'] && $s['id_user'] == $user->id))
                                                <form action="{{ route('portal-iot.scans.destroy', $s['id']) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus baris log scan ini?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2" title="Hapus Log">
                                                        <i class="fa-solid fa-trash-can"></i>
                                                    </button>
                                                </form>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">Belum ada riwayat tap kartu e-KTP.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if($user->isAdmin())
    <!-- TAB 2: PENDATAAN DEVICE IOT MULTIFUNGSI (KHUSUS ADMIN) -->
    <div class="tab-pane fade" id="tabDevices" role="tabpanel">
        <!-- Deteksi Device Baru Belum Terdaftar -->
        <div id="unknownDevicesBanner" class="alert alert-warning border-warning rounded-4 mb-4 {{ empty($detectedNewDevices) ? 'd-none' : '' }}">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div>
                    <h6 class="fw-bold mb-1"><i class="fa-solid fa-triangle-exclamation me-1"></i>Device ESP32 Baru Terdeteksi!</h6>
                    <div id="unknownDevicesList" class="small">
                        @foreach($detectedNewDevices as $unk)
                            <span class="badge bg-dark font-monospace me-1">{{ $unk['device_id'] }} ({{ $unk['ip'] ?? 'tanpa IP' }})</span>
                        @endforeach
                    </div>
                </div>
                <button type="button" class="btn btn-dark btn-sm rounded-pill px-3" id="btnQuickAddUnknown" data-bs-toggle="modal" data-bs-target="#modalTambahDevice">
                    <i class="fa-solid fa-plus me-1"></i> Daftarkan Device Ini
                </button>
            </div>
        </div>

        <div class="card-custom p-4 bg-white">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <div>
                    <h5 class="fw-bold mb-1"><i class="fa-solid fa-microchip text-success me-2"></i>Pendataan Device IoT (ESP32 Multifungsi)</h5>
                    <p class="text-muted small mb-0">Kelola perangkat ESP32 dan ubah <strong>Fungsi Aktif</strong> alat secara instan tanpa upload ulang kode Arduino.</p>
                </div>
                <button type="button" class="btn btn-primary-custom rounded-pill px-4 btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambahDevice">
                    <i class="fa-solid fa-plus me-1"></i> Tambah Device Baru
                </button>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Device ID &amp; Nama</th>
                            <th>Lokasi</th>
                            <th>Status &amp; IP</th>
                            <th style="min-width: 240px;">Fungsi Aktif (Switch Mode)</th>
                            <th>Status Alat</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="tbodyDevices">
                        @forelse($devices as $dev)
                            <tr data-device-id="{{ $dev->device_id }}">
                                <td>
                                    <div class="fw-bold text-dark">{{ $dev->nama_device }}</div>
                                    <span class="badge bg-dark font-monospace">{{ $dev->device_id }}</span>
                                </td>
                                <td class="text-muted">{{ $dev->lokasi ?? '-' }}</td>
                                <td>
                                    <span class="badge device-online-badge {{ $dev->is_online ? 'bg-success' : 'bg-secondary' }} rounded-pill">
                                        {{ $dev->is_online ? 'ONLINE' : 'OFFLINE' }}
                                    </span>
                                    <div class="font-monospace text-muted mt-1 device-ip-txt" style="font-size: 0.72rem;">
                                        IP: {{ $dev->ip_address ?? '-' }} • {{ $dev->last_seen_at ? $dev->last_seen_at->format('H:i:s') : '-' }}
                                    </div>
                                </td>
                                <td>
                                    <form action="{{ route('admin.iot.devices.switch', $dev->id) }}" method="POST" class="d-flex gap-1 align-items-center">
                                        @csrf
                                        <select name="id_fungsi" class="form-select form-select-sm fw-semibold" onchange="this.form.submit()">
                                            @foreach($functions as $fn)
                                                <option value="{{ $fn->id }}" {{ $dev->id_fungsi == $fn->id ? 'selected' : '' }}>
                                                    {{ $fn->nama_fungsi }} ({{ $fn->kode_fungsi }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </form>
                                </td>
                                <td>
                                    @if($dev->is_active)
                                        <span class="badge bg-success bg-opacity-10 text-success border border-success">Aktif</span>
                                    @else
                                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger">Dinonaktifkan</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <button type="button"
                                            class="btn btn-outline-primary btn-sm rounded-pill px-2 py-1 me-1 btn-edit-device"
                                            data-id="{{ $dev->id }}"
                                            data-device-id="{{ $dev->device_id }}"
                                            data-nama="{{ $dev->nama_device }}"
                                            data-lokasi="{{ $dev->lokasi }}"
                                            data-fungsi="{{ $dev->id_fungsi }}"
                                            data-active="{{ $dev->is_active ? '1' : '0' }}"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalEditDevice">
                                        <i class="fa-solid fa-pen"></i> Edit
                                    </button>
                                    <form action="{{ route('admin.iot.devices.destroy', $dev->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus device {{ $dev->nama_device }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-2 py-1">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">Belum ada device ESP32 yang didaftarkan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 3: PENDATAAN MASTER FUNGSI IOT (KHUSUS ADMIN) -->
    <div class="tab-pane fade" id="tabFunctions" role="tabpanel">
        <div class="card-custom p-4 bg-white">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <div>
                    <h5 class="fw-bold mb-1"><i class="fa-solid fa-sliders text-primary me-2"></i>Pendataan Master Fungsi IoT</h5>
                    <p class="text-muted small mb-0">Daftar mode operasi yang dapat dipasang pada alat ESP32 (pendaftaran e-KTP, sensor portal, cek saldo, absensi, dll).</p>
                </div>
                <button type="button" class="btn btn-primary-custom rounded-pill px-4 btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambahFungsi">
                    <i class="fa-solid fa-plus me-1"></i> Tambah Fungsi Baru
                </button>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Kode Fungsi</th>
                            <th>Nama Fungsi &amp; Deskripsi</th>
                            <th>Proteksi Kartu</th>
                            <th>Device Memakai</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($functions as $fn)
                            <tr>
                                <td><span class="badge bg-dark font-monospace">{{ $fn->kode_fungsi }}</span></td>
                                <td style="white-space: normal; min-width: 240px;">
                                    <div class="fw-bold text-dark">{{ $fn->nama_fungsi }}</div>
                                    <div class="text-muted" style="font-size: 0.78rem;">{{ $fn->deskripsi ?? '-' }}</div>
                                </td>
                                <td>
                                    @if($fn->butuh_kartu_terdaftar)
                                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger">Wajib Terdaftar (Tolak Asing)</span>
                                    @else
                                        <span class="badge bg-info bg-opacity-10 text-info border border-info">Terima Kartu Baru</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border">{{ $fn->devices()->count() }} Device</span>
                                </td>
                                <td class="text-end">
                                    <button type="button"
                                            class="btn btn-outline-primary btn-sm rounded-pill px-2 py-1 me-1 btn-edit-fungsi"
                                            data-id="{{ $fn->id }}"
                                            data-kode="{{ $fn->kode_fungsi }}"
                                            data-nama="{{ $fn->nama_fungsi }}"
                                            data-deskripsi="{{ $fn->deskripsi }}"
                                            data-butuh="{{ $fn->butuh_kartu_terdaftar ? '1' : '0' }}"
                                            data-active="{{ $fn->is_active ? '1' : '0' }}"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalEditFungsi">
                                        <i class="fa-solid fa-pen"></i> Edit
                                    </button>
                                    <form action="{{ route('admin.iot.functions.destroy', $fn->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus fungsi {{ $fn->nama_fungsi }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-2 py-1">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">Belum ada fungsi IoT terdaftar.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif
</div>

@if($user->isAdmin())
<!-- Modal Tambah Kartu (Create) -->
<div class="modal fade" id="modalTambahKartu" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <form action="{{ route('portal-iot.cards.store') }}" method="POST">
                @csrf
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold"><i class="fa-solid fa-plus-circle text-success me-2"></i>Tambah / Daftarkan Kartu e-KTP</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Pilih Warga Pemilik Kartu</label>
                        <select name="user_id" class="form-select" required>
                            <option value="{{ $user->id }}">{{ $user->nama }} (Akun Saya)</option>
                            @foreach($wargaList as $w)
                                @if($w->id !== $user->id)
                                    <option value="{{ $w->id }}">{{ $w->nama }} (RT {{ $w->rt }} - {{ $w->nik }})</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">UID Kartu e-KTP</label>
                        <div class="input-group">
                            <input type="text" name="rfid_uid" id="inpCreateUid" class="form-control font-monospace text-uppercase" placeholder="Contoh: E3A82C10" required>
                            <button type="button" class="btn btn-outline-primary btn-sm" id="btnAmbilUidCreate">
                                <i class="fa-solid fa-wifi me-1"></i> Ambil Scan Terakhir
                            </button>
                        </div>
                        <small class="text-muted">Tempelkan kartu ke ESP32 lalu klik <strong>Ambil Scan Terakhir</strong> atau ketik manual.</small>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success rounded-pill px-4 fw-bold">Simpan Kartu</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Kartu (Update) -->
<div class="modal fade" id="modalEditKartu" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <form id="formEditKartu" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold"><i class="fa-solid fa-pen-to-square text-primary me-2"></i>Edit UID Kartu e-KTP</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Pemilik Kartu</label>
                        <input type="text" id="editNamaWarga" class="form-control bg-light" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">UID Kartu e-KTP Baru</label>
                        <div class="input-group">
                            <input type="text" name="rfid_uid" id="inpEditUid" class="form-control font-monospace text-uppercase" required>
                            <button type="button" class="btn btn-outline-primary btn-sm" id="btnAmbilUidEdit">
                                <i class="fa-solid fa-wifi me-1"></i> Ambil Scan Terakhir
                            </button>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Tambah Device IoT -->
<div class="modal fade" id="modalTambahDevice" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <form action="{{ route('admin.iot.devices.store') }}" method="POST">
                @csrf
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold"><i class="fa-solid fa-microchip text-success me-2"></i>Daftarkan Device ESP32</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Device ID (Sesuai Settingan ESP32)</label>
                        <input type="text" name="device_id" id="inpAddDeviceId" class="form-control font-monospace" placeholder="Contoh: esp32-scanner-02" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Nama Device</label>
                        <input type="text" name="nama_device" class="form-control" placeholder="Contoh: ESP32 Pos RT 06" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Lokasi Pemasangan</label>
                        <input type="text" name="lokasi" class="form-control" placeholder="Contoh: Meja Pos RT 06 / Gerbang RW 19">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Fungsi Aktif Awal</label>
                        <select name="id_fungsi" class="form-select" required>
                            @foreach($functions as $fn)
                                <option value="{{ $fn->id }}">{{ $fn->nama_fungsi }} ({{ $fn->kode_fungsi }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="chkAddDeviceActive" checked>
                        <label class="form-check-label small fw-semibold" for="chkAddDeviceActive">Aktifkan Device Ini</label>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success rounded-pill px-4 fw-bold">Simpan Device</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Device IoT -->
<div class="modal fade" id="modalEditDevice" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <form id="formEditDevice" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold"><i class="fa-solid fa-pen-to-square text-primary me-2"></i>Edit Device ESP32</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Device ID</label>
                        <input type="text" name="device_id" id="editDevId" class="form-control font-monospace" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Nama Device</label>
                        <input type="text" name="nama_device" id="editDevNama" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Lokasi</label>
                        <input type="text" name="lokasi" id="editDevLokasi" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Fungsi Aktif</label>
                        <select name="id_fungsi" id="editDevFungsi" class="form-select" required>
                            @foreach($functions as $fn)
                                <option value="{{ $fn->id }}">{{ $fn->nama_fungsi }} ({{ $fn->kode_fungsi }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="editDevActive">
                        <label class="form-check-label small fw-semibold" for="editDevActive">Device Aktif</label>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Tambah Fungsi IoT -->
<div class="modal fade" id="modalTambahFungsi" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <form action="{{ route('admin.iot.functions.store') }}" method="POST">
                @csrf
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold"><i class="fa-solid fa-sliders text-primary me-2"></i>Tambah Fungsi IoT Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Kode Fungsi (Huruf Kapital/Underscore)</label>
                        <input type="text" name="kode_fungsi" class="form-control font-monospace text-uppercase" placeholder="Contoh: ABSENSI_RONDA" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Nama Fungsi</label>
                        <input type="text" name="nama_fungsi" class="form-control" placeholder="Contoh: Absensi Petugas Ronda Malam" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Deskripsi Fungsi</label>
                        <textarea name="deskripsi" rows="2" class="form-control" placeholder="Penjelasan cara kerja mode fungsi ini..."></textarea>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="butuh_kartu_terdaftar" value="1" id="chkAddButuhTerdaftar" checked>
                        <label class="form-check-label small fw-semibold" for="chkAddButuhTerdaftar">Wajib Kartu Terdaftar (Tolak Akses Jika Kartu Asing)</label>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold">Simpan Fungsi</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Fungsi IoT -->
<div class="modal fade" id="modalEditFungsi" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <form id="formEditFungsi" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold"><i class="fa-solid fa-pen-to-square text-primary me-2"></i>Edit Fungsi IoT</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Kode Fungsi</label>
                        <input type="text" id="editFnKode" class="form-control font-monospace bg-light" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Nama Fungsi</label>
                        <input type="text" name="nama_fungsi" id="editFnNama" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Deskripsi</label>
                        <textarea name="deskripsi" id="editFnDesk" rows="2" class="form-control"></textarea>
                    </div>
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" name="butuh_kartu_terdaftar" value="1" id="editFnButuh">
                        <label class="form-check-label small fw-semibold" for="editFnButuh">Wajib Kartu Terdaftar (Tolak Akses Jika Kartu Asing)</label>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="editFnActive">
                        <label class="form-check-label small fw-semibold" for="editFnActive">Fungsi Aktif</label>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    let lastHandledTimestamp = null;
    let currentScannedUid = null;
    const isAdmin = {{ $user->isAdmin() ? 'true' : 'false' }};
    const currentUserId = {{ $user->id }};
    const csrfToken = '{{ csrf_token() }}';

    // Populate modal edit kartu
    document.querySelectorAll('.btn-edit-kartu').forEach(btn => {
        btn.addEventListener('click', function() {
            document.getElementById('editNamaWarga').value = this.dataset.nama;
            document.getElementById('inpEditUid').value = this.dataset.uid;
            document.getElementById('formEditKartu').action = '{{ url("/portal-iot/cards") }}/' + this.dataset.id;
        });
    });

    // Populate modal edit device
    document.querySelectorAll('.btn-edit-device').forEach(btn => {
        btn.addEventListener('click', function() {
            document.getElementById('editDevId').value = this.dataset.deviceId;
            document.getElementById('editDevNama').value = this.dataset.nama;
            document.getElementById('editDevLokasi').value = this.dataset.lokasi || '';
            document.getElementById('editDevFungsi').value = this.dataset.fungsi || '';
            document.getElementById('editDevActive').checked = this.dataset.active === '1';
            document.getElementById('formEditDevice').action = '{{ url("/admin/iot/devices") }}/' + this.dataset.id;
        });
    });

    // Populate modal edit fungsi
    document.querySelectorAll('.btn-edit-fungsi').forEach(btn => {
        btn.addEventListener('click', function() {
            document.getElementById('editFnKode').value = this.dataset.kode;
            document.getElementById('editFnNama').value = this.dataset.nama;
            document.getElementById('editFnDesk').value = this.dataset.deskripsi || '';
            document.getElementById('editFnButuh').checked = this.dataset.butuh === '1';
            document.getElementById('editFnActive').checked = this.dataset.active === '1';
            document.getElementById('formEditFungsi').action = '{{ url("/admin/iot/functions") }}/' + this.dataset.id;
        });
    });

    function ambilScanKeInput(targetInputId) {
        fetch('{{ route("api.iot.rfid.latest") }}')
            .then(r => r.json())
            .then(res => {
                if (res && res.status === 'available' && res.data && res.data.rfid_uid) {
                    document.getElementById(targetInputId).value = res.data.rfid_uid;
                } else {
                    alert('Belum ada kartu yang ditap dalam 5 menit terakhir. Silakan tempelkan e-KTP ke ESP32 dulu.');
                }
            })
            .catch(() => alert('Gagal mengambil data scan terakhir.'));
    }

    document.getElementById('btnAmbilUidCreate')?.addEventListener('click', () => ambilScanKeInput('inpCreateUid'));
    document.getElementById('btnAmbilUidEdit')?.addEventListener('click', () => ambilScanKeInput('inpEditUid'));

    function refreshPortalStatus() {
        fetch('{{ route("portal-iot.status") }}')
            .then(r => r.json())
            .then(data => {
                const badge = document.getElementById('badgeDeviceStatus');
                const txtStatus = document.getElementById('txtDeviceStatus');
                if (data.device_online) {
                    badge.className = 'badge bg-success rounded-pill px-3 py-2';
                    txtStatus.textContent = 'ESP32 ONLINE';
                } else {
                    badge.className = 'badge bg-secondary rounded-pill px-3 py-2';
                    txtStatus.textContent = 'STANDBY / OFFLINE';
                }
                if (data.device_info) {
                    document.getElementById('txtDeviceId').textContent = data.device_info.device_id || '-';
                    document.getElementById('txtDeviceIp').textContent = data.device_info.ip || '-';
                }

                // Update status online tiap device di Tab Devices (Admin)
                if (isAdmin && Array.isArray(data.devices)) {
                    data.devices.forEach(d => {
                        const row = document.querySelector(`tr[data-device-id="${d.device_id}"]`);
                        if (row) {
                            const b = row.querySelector('.device-online-badge');
                            const ipTxt = row.querySelector('.device-ip-txt');
                            if (b) {
                                b.className = 'badge device-online-badge rounded-pill ' + (d.is_online ? 'bg-success' : 'bg-secondary');
                                b.textContent = d.is_online ? 'ONLINE' : 'OFFLINE';
                            }
                            if (ipTxt) {
                                ipTxt.textContent = `IP: ${d.ip_address || '-'} • ${d.last_seen || '-'}`;
                            }
                        }
                    });
                }

                if (isAdmin && Array.isArray(data.unknown_devices) && data.unknown_devices.length > 0) {
                    const banner = document.getElementById('unknownDevicesBanner');
                    const list = document.getElementById('unknownDevicesList');
                    if (banner && list) {
                        banner.classList.remove('d-none');
                        list.innerHTML = data.unknown_devices.map(u =>
                            `<span class="badge bg-dark font-monospace me-1">${u.device_id} (${u.ip || 'tanpa IP'})</span>`
                        ).join('');
                        const firstId = data.unknown_devices[0].device_id;
                        document.getElementById('btnQuickAddUnknown')?.addEventListener('click', () => {
                            document.getElementById('inpAddDeviceId').value = firstId;
                        });
                    }
                }

                if (data.latest_scan && data.latest_scan.rfid_uid) {
                    const scan = data.latest_scan;
                    currentScannedUid = scan.rfid_uid;

                    document.getElementById('liveWaitingBox').classList.add('d-none');
                    document.getElementById('liveResultBox').classList.remove('d-none');
                    document.getElementById('liveScanTime').textContent = scan.scanned_time || '-';
                    document.getElementById('liveScanFungsi').textContent = 'MODE: ' + (scan.nama_fungsi || scan.kode_fungsi || 'SCANNER');
                    document.getElementById('liveScanUid').textContent = scan.rfid_uid;

                    const alertEl = document.getElementById('liveResultAlert');
                    const ownerEl = document.getElementById('liveScanOwner');
                    const actionUnreg = document.getElementById('actionUnregistered');

                    if (scan.registered) {
                        alertEl.className = 'alert alert-success border-success rounded-3 mb-3';
                        ownerEl.innerHTML = '<i class="fa-solid fa-door-open me-1"></i> <strong>Terdaftar / Diizinkan</strong> — Pemilik: ' + (scan.user_nama || '-') + ' (' + (scan.user_nik || '-') + ')';
                        if (actionUnreg) actionUnreg.classList.add('d-none');
                    } else {
                        alertEl.className = 'alert alert-warning border-warning rounded-3 mb-3';
                        ownerEl.innerHTML = '<i class="fa-solid fa-shield-halved me-1"></i> <strong>Belum Terdaftar</strong> (Akses Portal Ditolak hingga didaftarkan).';
                        if (actionUnreg) actionUnreg.classList.remove('d-none');

                        const toggleAuto = document.getElementById('toggleAutoPair');
                        if (isAdmin && toggleAuto && toggleAuto.checked && scan.scanned_at !== lastHandledTimestamp) {
                            lastHandledTimestamp = scan.scanned_at;
                            pairToSelf(scan.rfid_uid);
                        }
                    }
                }

                if (Array.isArray(data.recent_scans)) {
                    const tbody = document.getElementById('tbodyRecentScans');
                    if (data.recent_scans.length === 0) {
                        tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">Belum ada riwayat tap kartu e-KTP.</td></tr>';
                    } else {
                        tbody.innerHTML = data.recent_scans.map(s => {
                            const wargaHtml = s.nama
                                ? `<div class="fw-semibold text-dark">${s.nama}</div><div class="text-muted" style="font-size:0.72rem;">${s.rt_rw || ''}</div>`
                                : '<span class="text-muted fst-italic">Belum terdaftar</span>';
                            const badgeHtml = s.status === 'processed'
                                ? '<span class="badge bg-success bg-opacity-10 text-success border border-success">DIIZINKAN</span>'
                                : '<span class="badge bg-danger bg-opacity-10 text-danger border border-danger">DITOLAK</span>';
                            const canDelete = isAdmin || (s.id_user && s.id_user == currentUserId);
                            const delHtml = canDelete
                                ? `<form action="{{ url('/portal-iot/scans') }}/${s.id}" method="POST" class="d-inline" onsubmit="return confirm('Hapus baris log scan ini?')">
                                    <input type="hidden" name="_token" value="${csrfToken}">
                                    <input type="hidden" name="_method" value="DELETE">
                                    <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2" title="Hapus Log"><i class="fa-solid fa-trash-can"></i></button>
                                   </form>`
                                : '<span class="text-muted">-</span>';
                            return `<tr>
                                <td class="text-muted">${s.waktu}</td>
                                <td class="font-monospace fw-bold">${s.rfid_uid}</td>
                                <td>${wargaHtml}</td>
                                <td>
                                    <div class="font-monospace">${s.device_id || '-'}</div>
                                    <span class="badge bg-light text-primary border" style="font-size:0.68rem;">${s.kode_fungsi || '-'}</span>
                                </td>
                                <td>${badgeHtml}</td>
                                <td class="text-end">${delHtml}</td>
                            </tr>`;
                        }).join('');
                    }
                }
            })
            .catch(() => {});
    }

    function pairToSelf(uid) {
        const fb = document.getElementById('liveActionFeedback');
        fb.innerHTML = '<span class="text-primary">Mendaftarkan UID ' + uid + ' ke akun Anda...</span>';
        fetch('{{ route("profil.rfid.pair") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({ rfid_uid: uid })
        })
        .then(async r => {
            const json = await r.json();
            if (r.ok && json.status === 'success') {
                fb.innerHTML = '<span class="text-success fw-bold">' + json.message + '</span>';
                setTimeout(() => location.reload(), 1000);
            } else {
                fb.innerHTML = '<span class="text-danger fw-bold">' + (json.message || 'Gagal mendaftar.') + '</span>';
            }
        });
    }

    document.getElementById('btnPairSelf')?.addEventListener('click', function() {
        if (currentScannedUid) pairToSelf(currentScannedUid);
    });

    document.getElementById('btnPairAdmin')?.addEventListener('click', function() {
        const userId = document.getElementById('selectWargaAdmin').value;
        const fb = document.getElementById('liveActionFeedback');
        if (!currentScannedUid || !userId) {
            fb.innerHTML = '<span class="text-danger">Pilih warga terlebih dahulu.</span>';
            return;
        }
        fetch('{{ route("portal-iot.pair-warga") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({ rfid_uid: currentScannedUid, user_id: userId })
        })
        .then(async r => {
            const json = await r.json();
            if (r.ok && json.status === 'success') {
                fb.innerHTML = '<span class="text-success fw-bold">' + json.message + '</span>';
                setTimeout(() => location.reload(), 900);
            } else {
                fb.innerHTML = '<span class="text-danger fw-bold">' + (json.message || 'Gagal mendaftar.') + '</span>';
            }
        });
    });

    refreshPortalStatus();
    setInterval(refreshPortalStatus, 2000);
});
</script>
@endsection
