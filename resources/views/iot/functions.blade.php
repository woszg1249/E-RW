@extends('layouts.app')

@section('title', 'Pendataan Master Fungsi IoT')
@section('page_title', 'Pendataan Fungsi IoT Multifungsi')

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
    <div class="col-12">
        <div class="card-custom p-4 bg-white d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h5 class="fw-bold mb-1"><i class="fa-solid fa-sliders text-primary me-2"></i>Pendataan Master Fungsi IoT (Khusus Admin)</h5>
                <p class="text-muted small mb-0">Atur daftar mode fungsi yang dapat dijalankan oleh alat ESP32 (pendaftaran e-KTP, sensor portal gerbang, cek saldo, absensi, dll).</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('admin.iot.devices.index') }}" class="btn btn-outline-success rounded-pill px-3 btn-sm">
                    <i class="fa-solid fa-microchip me-1"></i> Kelola Device (Online/Offline)
                </a>
                <button type="button" class="btn btn-primary-custom rounded-pill px-4 btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambahFungsi">
                    <i class="fa-solid fa-plus me-1"></i> Tambah Fungsi Baru
                </button>
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="card-custom p-4 bg-white">
            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Kode Fungsi</th>
                            <th>Nama Fungsi &amp; Deskripsi</th>
                            <th>Aturan Proteksi Kartu</th>
                            <th>Device yang Memakai</th>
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
                                    @forelse($fn->devices as $dev)
                                        <span class="badge {{ $dev->is_active && $dev->is_online ? 'bg-success' : 'bg-secondary' }} font-monospace me-1 mb-1">
                                            {{ $dev->device_id }} ({{ $dev->is_active && $dev->is_online ? 'Online' : 'Offline' }})
                                        </span>
                                    @empty
                                        <span class="text-muted fst-italic">Belum dipasang ke device</span>
                                    @endforelse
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
@endsection

@section('scripts')
<script>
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
</script>
@endsection
