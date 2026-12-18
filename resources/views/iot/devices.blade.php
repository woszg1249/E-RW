@extends('layouts.app')

@section('title', 'Pendataan Device IoT (Online & Offline)')
@section('page_title', 'Pendataan Device IoT (ESP32 Multifungsi)')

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

<div class="row g-4">
    <!-- Header Action -->
    <div class="col-12">
        <div class="card-custom p-4 bg-white d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h5 class="fw-bold mb-1"><i class="fa-solid fa-microchip text-success me-2"></i>Pendataan Device IoT ESP32 (Khusus Admin)</h5>
                <p class="text-muted small mb-0">Pantau mana alat yang sedang <strong>ONLINE</strong> vs <strong>OFFLINE</strong> secara terpisah &amp; ubah fungsi aktif alat tanpa upload ulang kode.</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('admin.iot.functions.index') }}" class="btn btn-outline-primary rounded-pill px-3 btn-sm">
                    <i class="fa-solid fa-sliders me-1"></i> Kelola Fungsi IoT
                </a>
                <a href="{{ route('portal-iot.index') }}" class="btn btn-outline-dark rounded-pill px-3 btn-sm">
                    <i class="fa-solid fa-rss me-1"></i> Pemindai Kartu
                </a>
                <button type="button" class="btn btn-primary-custom rounded-pill px-4 btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambahDevice">
                    <i class="fa-solid fa-plus me-1"></i> Tambah Device Baru
                </button>
            </div>
        </div>
    </div>

    <!-- Counter Ringkasan Status -->
    <div class="col-6 col-md-4">
        <div class="card-custom p-3 bg-white h-100 border-start border-4 border-primary">
            <div class="small text-muted">Total Device Terdaftar</div>
            <div class="fs-3 fw-bold text-dark" id="countTotalDevices">{{ $devices->count() }}</div>
        </div>
    </div>
    <div class="col-6 col-md-4">
        <div class="card-custom p-3 bg-white h-100 border-start border-4 border-success">
            <div class="small text-success fw-semibold"><i class="fa-solid fa-circle me-1" style="font-size: 0.6rem;"></i>Sedang ONLINE</div>
            <div class="fs-3 fw-bold text-success" id="countOnlineDevices">{{ $onlineDevices->count() }}</div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="card-custom p-3 bg-white h-100 border-start border-4 border-danger">
            <div class="small text-danger fw-semibold"><i class="fa-solid fa-circle-xmark me-1"></i>Sedang OFFLINE / Nonaktif</div>
            <div class="fs-3 fw-bold text-danger" id="countOfflineDevices">{{ $offlineDevices->count() }}</div>
        </div>
    </div>

    <!-- Deteksi Device Baru Belum Terdaftar -->
    <div class="col-12 {{ empty($detectedNewDevices) ? 'd-none' : '' }}" id="unknownDevicesBanner">
        <div class="alert alert-warning border-warning rounded-4 mb-0">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div>
                    <h6 class="fw-bold mb-1"><i class="fa-solid fa-triangle-exclamation me-1"></i>Device ESP32 Baru Terdeteksi (Belum Didata)!</h6>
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
    </div>

    <!-- PANEL 1: PERANGKAT SEDANG ONLINE -->
    <div class="col-12">
        <div class="card-custom p-4 bg-white border-top border-4 border-success">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <div>
                    <h6 class="fw-bold text-success mb-0">
                        <span class="spinner-grow spinner-grow-sm text-success me-1" role="status"></span>
                        Alat Sedang ONLINE (Terhubung &amp; Aktif)
                    </h6>
                    <small class="text-muted">Perangkat yang aktif mengirim sinyal heartbeat dalam 20 detik terakhir</small>
                </div>
                <span class="badge bg-success rounded-pill px-3 py-2" id="badgeOnlineHeader">{{ $onlineDevices->count() }} Alat Online</span>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Device ID &amp; Nama</th>
                            <th>Lokasi</th>
                            <th>IP &amp; Heartbeat</th>
                            <th style="min-width: 240px;">Fungsi Aktif (Switch Mode)</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="tbodyOnlineDevices">
                        @forelse($onlineDevices as $dev)
                            @include('iot.partials_device_row', ['dev' => $dev, 'functions' => $functions, 'isOnlineRow' => true])
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">Tidak ada alat ESP32 yang sedang online saat ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- PANEL 2: PERANGKAT SEDANG OFFLINE / NONAKTIF -->
    <div class="col-12">
        <div class="card-custom p-4 bg-white border-top border-4 border-danger">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <div>
                    <h6 class="fw-bold text-danger mb-0">
                        <i class="fa-solid fa-plug-circle-xmark me-2"></i>Alat Sedang OFFLINE / Dinonaktifkan
                    </h6>
                    <small class="text-muted">Perangkat yang sedang mati, terputus dari WiFi, atau dinonaktifkan Admin</small>
                </div>
                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger rounded-pill px-3 py-2" id="badgeOfflineHeader">{{ $offlineDevices->count() }} Alat Offline</span>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Device ID &amp; Nama</th>
                            <th>Lokasi</th>
                            <th>IP &amp; Terakhir Aktif</th>
                            <th style="min-width: 240px;">Fungsi Aktif (Switch Mode)</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="tbodyOfflineDevices">
                        @forelse($offlineDevices as $dev)
                            @include('iot.partials_device_row', ['dev' => $dev, 'functions' => $functions, 'isOnlineRow' => false])
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">Semua alat terdaftar sedang dalam kondisi ONLINE!</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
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
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const csrfToken = '{{ csrf_token() }}';
    const functionsList = @json($functions->map(fn($f) => ['id' => $f->id, 'nama' => $f->nama_fungsi, 'kode' => $f->kode_fungsi])->values());

    function bindEditButtons() {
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
    }
    bindEditButtons();

    function renderDeviceRow(d, isOnline) {
        const badgeStatus = isOnline
            ? '<span class="badge bg-success rounded-pill"><i class="fa-solid fa-circle me-1" style="font-size:0.55rem;"></i>ONLINE</span>'
            : (d.is_active
                ? '<span class="badge bg-secondary rounded-pill">OFFLINE</span>'
                : '<span class="badge bg-danger rounded-pill">DINONAKTIFKAN</span>');

        const optionsHtml = functionsList.map(fn =>
            `<option value="${fn.id}" ${d.id_fungsi == fn.id ? 'selected' : ''}>${fn.nama} (${fn.kode})</option>`
        ).join('');

        return `<tr>
            <td>
                <div class="fw-bold text-dark">${d.nama_device}</div>
                <span class="badge bg-dark font-monospace">${d.device_id}</span>
            </td>
            <td class="text-muted">${d.lokasi || '-'}</td>
            <td>
                ${badgeStatus}
                <div class="font-monospace text-muted mt-1" style="font-size: 0.72rem;">IP: ${d.ip_address || '-'} • ${d.last_seen || '-'}</div>
            </td>
            <td>
                <form action="{{ url('/admin/iot/devices') }}/${d.id}/switch-function" method="POST">
                    <input type="hidden" name="_token" value="${csrfToken}">
                    <select name="id_fungsi" class="form-select form-select-sm fw-semibold" onchange="this.form.submit()">
                        ${optionsHtml}
                    </select>
                </form>
            </td>
            <td class="text-end">
                <button type="button"
                        class="btn btn-outline-primary btn-sm rounded-pill px-2 py-1 me-1 btn-edit-device"
                        data-id="${d.id}"
                        data-device-id="${d.device_id}"
                        data-nama="${d.nama_device}"
                        data-lokasi="${d.lokasi || ''}"
                        data-fungsi="${d.id_fungsi || ''}"
                        data-active="${d.is_active ? '1' : '0'}"
                        data-bs-toggle="modal"
                        data-bs-target="#modalEditDevice">
                    <i class="fa-solid fa-pen"></i> Edit
                </button>
                <form action="{{ url('/admin/iot/devices') }}/${d.id}" method="POST" class="d-inline" onsubmit="return confirm('Hapus device ${d.nama_device}?')">
                    <input type="hidden" name="_token" value="${csrfToken}">
                    <input type="hidden" name="_method" value="DELETE">
                    <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-2 py-1">
                        <i class="fa-solid fa-trash"></i>
                    </button>
                </form>
            </td>
        </tr>`;
    }

    function refreshDeviceSplit() {
        // Jangan re-render saat user sedang membuka dropdown atau modal
        const activeTag = document.activeElement ? document.activeElement.tagName : '';
        if (activeTag === 'SELECT' || document.querySelector('.modal.show')) return;

        fetch('{{ route("portal-iot.status") }}')
            .then(r => r.json())
            .then(data => {
                if (Array.isArray(data.devices)) {
                    const online = data.devices.filter(d => d.is_active && d.is_online);
                    const offline = data.devices.filter(d => !d.is_active || !d.is_online);

                    document.getElementById('countTotalDevices').textContent = data.devices.length;
                    document.getElementById('countOnlineDevices').textContent = online.length;
                    document.getElementById('countOfflineDevices').textContent = offline.length;
                    document.getElementById('badgeOnlineHeader').textContent = online.length + ' Alat Online';
                    document.getElementById('badgeOfflineHeader').textContent = offline.length + ' Alat Offline';

                    document.getElementById('tbodyOnlineDevices').innerHTML = online.length
                        ? online.map(d => renderDeviceRow(d, true)).join('')
                        : '<tr><td colspan="5" class="text-center text-muted py-4">Tidak ada alat ESP32 yang sedang online saat ini.</td></tr>';

                    document.getElementById('tbodyOfflineDevices').innerHTML = offline.length
                        ? offline.map(d => renderDeviceRow(d, false)).join('')
                        : '<tr><td colspan="5" class="text-center text-muted py-4">Semua alat terdaftar sedang dalam kondisi ONLINE!</td></tr>';

                    bindEditButtons();
                }

                if (Array.isArray(data.unknown_devices) && data.unknown_devices.length > 0) {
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
            })
            .catch(() => {});
    }

    setInterval(refreshDeviceSplit, 2500);
});
</script>
@endsection
