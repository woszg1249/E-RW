<?php

use App\Http\Controllers\AsetController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BankSampahController;
use App\Http\Controllers\BankWargaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\IotManagementController;
use App\Http\Controllers\KegiatanController;
use App\Http\Controllers\KeuanganController;
use App\Http\Controllers\KoperasiController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\MigrasiController;
use App\Http\Controllers\PengaduanController;
use App\Http\Controllers\PosyanduController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RfidController;
use App\Http\Controllers\SuratController;
use App\Http\Controllers\TagihanController;
use App\Http\Controllers\UmkmController;
use App\Http\Controllers\WargaController;
use Illuminate\Support\Facades\Route;

// Public Landing Page & Panduan Penggunaan
Route::get('/', [LandingController::class, 'index'])->name('landing');
Route::get('/panduan', [LandingController::class, 'panduan'])->name('panduan');

// Guest Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::get('/ajax/check-nik', [AuthController::class, 'checkNik'])->name('ajax.check.nik');
    Route::get('/ajax/check-kk', [AuthController::class, 'checkKk'])->name('ajax.check.kk');
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'processForgotPassword'])->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'updatePassword'])->name('password.update');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Public IoT Scan Endpoint
Route::post('/api/iot/koperasi/scan', [KoperasiController::class, 'apiIotScan'])->name('api.iot.koperasi.scan');
Route::post('/api/iot/bank-warga/tap', [BankWargaController::class, 'apiIotTap'])->name('api.iot.bank_warga.tap');
Route::post('/api/iot/rfid/tap', [RfidController::class, 'apiTap'])->name('api.iot.rfid.tap');
Route::post('/api/iot/rfid/pair', [RfidController::class, 'apiPair'])->name('api.iot.rfid.pair');
Route::get('/api/iot/rfid/latest', [RfidController::class, 'latestScan'])->name('api.iot.rfid.latest');

// Endpoint IoT Kelompok ESP32 (Final Firmware)
Route::post('/api/rfid/tap', [RfidController::class, 'tap'])->name('api.rfid.tap');
Route::post('/api/rfid/heartbeat', [RfidController::class, 'heartbeat'])->name('api.rfid.heartbeat');

// Protected Routes (Warga & Admin)
Route::middleware('auth')->group(function () {
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/home', fn () => redirect()->route('dashboard'))->name('home');

    // Keuangan Kas RT (Khusus Admin / Pengurus RT)
    Route::get('/keuangan', [KeuanganController::class, 'index'])->name('keuangan.index')->middleware('admin');
    Route::post('/keuangan', [KeuanganController::class, 'store'])->name('keuangan.store')->middleware('admin');
    Route::delete('/keuangan/{id}', [KeuanganController::class, 'destroy'])->name('keuangan.destroy')->middleware('admin');
    Route::get('/keuangan/laporan', [KeuanganController::class, 'laporan'])->name('keuangan.laporan');

    // Tagihan Iuran
    Route::get('/tagihan', [TagihanController::class, 'index'])->name('tagihan.index');
    Route::post('/tagihan/generate', [TagihanController::class, 'generate'])->name('tagihan.generate')->middleware('admin');
    Route::post('/tagihan/{id}/bayar', [TagihanController::class, 'bayar'])->name('tagihan.bayar');
    Route::post('/tagihan/{id}/dismiss', [TagihanController::class, 'dismissNotif'])->name('tagihan.dismiss');

    // Warga & Kartu Keluarga (KK)
    Route::get('/warga', [WargaController::class, 'index'])->name('warga.index')->middleware('admin');
    Route::post('/warga', [WargaController::class, 'store'])->name('warga.store')->middleware('admin');
    Route::put('/warga/{id}', [WargaController::class, 'update'])->name('warga.update')->middleware('admin');
    Route::delete('/warga/{id}', [WargaController::class, 'destroy'])->name('warga.destroy')->middleware('admin');
    Route::post('/warga/{id}/acc', [WargaController::class, 'accWarga'])->name('warga.acc')->middleware('admin');
    Route::post('/warga/{id}/tolak', [WargaController::class, 'tolakWarga'])->name('warga.tolak')->middleware('admin');
    Route::post('/warga/{id}/rfid', [RfidController::class, 'updateRfid'])->name('warga.rfid.update')->middleware('admin');
    Route::get('/kk', [WargaController::class, 'kelolaKK'])->name('warga.kk');
    Route::get('/kk/{no_kk}/cetak', [WargaController::class, 'cetakKK'])->name('warga.kk.cetak');

    // Kegiatan RT/RW
    Route::get('/kegiatan', [KegiatanController::class, 'index'])->name('kegiatan.index');
    Route::post('/kegiatan', [KegiatanController::class, 'store'])->name('kegiatan.store');
    Route::put('/kegiatan/{id}', [KegiatanController::class, 'update'])->name('kegiatan.update');
    Route::match(['get', 'delete'], '/kegiatan/{id}', [KegiatanController::class, 'destroy'])->name('kegiatan.destroy');
    Route::get('/kegiatan/{id}/hapus', [KegiatanController::class, 'destroy'])->name('kegiatan.hapus');

    // Surat Pengantar RT/RW
    Route::get('/surat', [SuratController::class, 'index'])->name('surat.index');
    Route::post('/surat', [SuratController::class, 'store'])->name('surat.store');
    Route::post('/surat/{id}/status', [SuratController::class, 'updateStatus'])->name('surat.status')->middleware('admin');
    Route::get('/surat/{id}/cetak', [SuratController::class, 'cetak'])->name('surat.cetak');

    // Laporan / Aspirasi / Pengaduan Warga
    Route::get('/pengaduan', [PengaduanController::class, 'index'])->name('pengaduan.index');
    Route::post('/pengaduan', [PengaduanController::class, 'store'])->name('pengaduan.store');
    Route::post('/pengaduan/{id}/status', [PengaduanController::class, 'updateStatus'])->name('pengaduan.status')->middleware('admin');
    Route::delete('/pengaduan/{id}', [PengaduanController::class, 'destroy'])->name('pengaduan.destroy');

    // Posyandu Balita
    Route::get('/posyandu', [PosyanduController::class, 'index'])->name('posyandu.index');
    Route::post('/posyandu', [PosyanduController::class, 'store'])->name('posyandu.store');
    Route::delete('/posyandu/{id}', [PosyanduController::class, 'destroy'])->name('posyandu.destroy')->middleware('admin');
    Route::get('/posyandu/cetak', [PosyanduController::class, 'cetak'])->name('posyandu.cetak');
    Route::get('/posyandu/{id}/cetak', [PosyanduController::class, 'cetakDokumen'])->name('posyandu.cetak.dokumen');

    // Bank Sampah
    Route::get('/bank-sampah', [BankSampahController::class, 'index'])->name('bank-sampah.index');
    Route::post('/bank-sampah', [BankSampahController::class, 'store'])->name('bank-sampah.store');
    Route::post('/bank-sampah/{id}/status', [BankSampahController::class, 'updateStatus'])->name('bank-sampah.status')->middleware('admin');
    Route::delete('/bank-sampah/{id}', [BankSampahController::class, 'destroy'])->name('bank-sampah.destroy')->middleware('admin');

    // Bank Lokal Digital Warga RW 19
    Route::get('/bank-warga', [BankWargaController::class, 'index'])->name('bank-warga.index');
    Route::post('/bank-warga/topup', [BankWargaController::class, 'topup'])->name('bank-warga.topup');
    Route::post('/bank-warga/daftar', [BankWargaController::class, 'daftarOtomatis'])->name('bank-warga.daftar');

    // Portal IoT & Daftar RFID Real-Time + CRUD Pemindai Kartu (Admin only untuk CRUD)
    Route::get('/portal-iot', [RfidController::class, 'portalIot'])->name('portal-iot.index');
    Route::get('/portal-iot/status', [RfidController::class, 'portalStatus'])->name('portal-iot.status');
    Route::post('/portal-iot/pair-warga', [RfidController::class, 'adminPairAjax'])->name('portal-iot.pair-warga')->middleware('admin');
    Route::post('/portal-iot/cards', [RfidController::class, 'storeCard'])->name('portal-iot.cards.store')->middleware('admin');
    Route::put('/portal-iot/cards/{id}', [RfidController::class, 'updateCard'])->name('portal-iot.cards.update')->middleware('admin');
    Route::delete('/portal-iot/cards/{id}', [RfidController::class, 'destroyCard'])->name('portal-iot.cards.destroy')->middleware('admin');
    Route::delete('/portal-iot/scans/{id}', [RfidController::class, 'destroyScan'])->name('portal-iot.scans.destroy');

    // Pendataan Device & Pendataan Fungsi IoT Multifungsi (KHUSUS ADMIN)
    Route::middleware('admin')->prefix('admin/iot')->name('admin.iot.')->group(function () {
        Route::get('/devices', [IotManagementController::class, 'devicesIndex'])->name('devices.index');
        Route::post('/devices', [IotManagementController::class, 'storeDevice'])->name('devices.store');
        Route::put('/devices/{id}', [IotManagementController::class, 'updateDevice'])->name('devices.update');
        Route::post('/devices/{id}/switch-function', [IotManagementController::class, 'switchDeviceFunction'])->name('devices.switch');
        Route::delete('/devices/{id}', [IotManagementController::class, 'destroyDevice'])->name('devices.destroy');

        Route::get('/functions', [IotManagementController::class, 'functionsIndex'])->name('functions.index');
        Route::post('/functions', [IotManagementController::class, 'storeFunction'])->name('functions.store');
        Route::put('/functions/{id}', [IotManagementController::class, 'updateFunction'])->name('functions.update');
        Route::delete('/functions/{id}', [IotManagementController::class, 'destroyFunction'])->name('functions.destroy');
    });

    // UMKM Warga
    Route::get('/umkm', [UmkmController::class, 'index'])->name('umkm.index');
    Route::post('/umkm', [UmkmController::class, 'store'])->name('umkm.store');
    Route::put('/umkm/{id}', [UmkmController::class, 'update'])->name('umkm.update');
    Route::delete('/umkm/{id}', [UmkmController::class, 'destroy'])->name('umkm.destroy')->middleware('admin');

    // Koperasi Simpan Pinjam
    Route::get('/koperasi', [KoperasiController::class, 'index'])->name('koperasi.index');
    Route::post('/koperasi/anggota', [KoperasiController::class, 'storeAnggota'])->name('koperasi.anggota');
    Route::post('/koperasi/simpanan', [KoperasiController::class, 'storeSimpanan'])->name('koperasi.simpanan');
    Route::post('/koperasi/pinjaman', [KoperasiController::class, 'storePinjaman'])->name('koperasi.pinjaman');
    Route::post('/koperasi/pinjaman/{id}/status', [KoperasiController::class, 'updateStatusPinjaman'])->name('koperasi.pinjaman.status')->middleware('admin');
    Route::post('/koperasi/cicilan', [KoperasiController::class, 'storeCicilan'])->name('koperasi.cicilan');

    // Aset & Inventaris RT
    Route::get('/aset', [AsetController::class, 'index'])->name('aset.index');
    Route::post('/aset', [AsetController::class, 'store'])->name('aset.store')->middleware('admin');
    Route::post('/aset/pinjam', [AsetController::class, 'pinjam'])->name('aset.pinjam');
    Route::post('/aset/pinjam/{id}/status', [AsetController::class, 'updateStatusPeminjaman'])->name('aset.pinjam.status')->middleware('admin');

    // Profil Pengguna & Self-Pairing e-KTP IoT
    Route::get('/profil', [ProfileController::class, 'index'])->name('profil.index');
    Route::post('/profil', [ProfileController::class, 'update'])->name('profil.update');
    Route::post('/profil/rfid/pair', [RfidController::class, 'pairSelf'])->name('profil.rfid.pair');
    Route::post('/profil/rfid/unbind', [RfidController::class, 'unbindSelf'])->name('profil.rfid.unbind');

    // Manajemen Migrasi & Database (Khusus Admin)
    Route::middleware('admin')->prefix('admin/migrasi')->group(function () {
        Route::get('/', [MigrasiController::class, 'index'])->name('admin.migrasi');
        Route::post('/run', [MigrasiController::class, 'runMigration'])->name('admin.migrasi.run');
        Route::post('/seed', [MigrasiController::class, 'runSeeder'])->name('admin.migrasi.seed');
        Route::post('/clear-cache', [MigrasiController::class, 'clearCache'])->name('admin.migrasi.cache');
    });
});
