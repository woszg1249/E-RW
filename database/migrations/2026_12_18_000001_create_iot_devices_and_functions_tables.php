<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('iot_functions')) {
            Schema::create('iot_functions', function (Blueprint $table) {
                $table->id();
                $table->string('kode_fungsi', 50)->unique();
                $table->string('nama_fungsi', 100);
                $table->text('deskripsi')->nullable();
                $table->boolean('butuh_kartu_terdaftar')->default(false);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('iot_devices')) {
            Schema::create('iot_devices', function (Blueprint $table) {
                $table->id();
                $table->string('device_id', 100)->unique();
                $table->string('nama_device', 100);
                $table->string('lokasi', 150)->nullable();
                $table->unsignedBigInteger('id_fungsi')->nullable()->index();
                $table->string('ip_address', 64)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamp('last_seen_at')->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('iot_koperasi_scans') && !Schema::hasColumn('iot_koperasi_scans', 'kode_fungsi')) {
            Schema::table('iot_koperasi_scans', function (Blueprint $table) {
                $table->string('kode_fungsi', 50)->nullable()->after('device_id');
            });
        }

        // Seed fungsi default agar langsung siap dipakai Admin
        $now = now();
        $defaultFunctions = [
            [
                'kode_fungsi' => 'REGISTER_EKTP',
                'nama_fungsi' => 'Pendaftaran e-KTP & Bank Warga',
                'deskripsi' => 'Membaca UID kartu e-KTP fisik untuk pendaftaran ke akun warga dan aktivasi rekening Bank Digital Warga di Pos RT.',
                'butuh_kartu_terdaftar' => false,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'kode_fungsi' => 'PORTAL_GERBANG',
                'nama_fungsi' => 'Sensor Portal Gerbang Perumahan',
                'deskripsi' => 'Kontrol akses portal perumahan otomatis. Kartu e-KTP yang terdaftar diizinkan masuk; kartu asing ditolak.',
                'butuh_kartu_terdaftar' => true,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'kode_fungsi' => 'CEK_IDENTITAS',
                'nama_fungsi' => 'Cek Identitas, Saldo & Iuran Warga',
                'deskripsi' => 'Menampilkan profil warga, saldo Bank Digital Warga, dan status tunggakan iuran secara real-time saat kartu ditempel.',
                'butuh_kartu_terdaftar' => true,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'kode_fungsi' => 'KOPERASI_ABSENSI',
                'nama_fungsi' => 'Koperasi & Absensi Kegiatan RT',
                'deskripsi' => 'Identifikasi anggota koperasi simpan pinjam atau pencatatan kehadiran warga pada kegiatan/ronda RT.',
                'butuh_kartu_terdaftar' => true,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ];

        foreach ($defaultFunctions as $fn) {
            DB::table('iot_functions')->insertOrIgnore($fn);
        }

        // Seed 1 device awal jika tabel masih kosong
        if (DB::table('iot_devices')->count() === 0) {
            $regFuncId = DB::table('iot_functions')->where('kode_fungsi', 'REGISTER_EKTP')->value('id');
            DB::table('iot_devices')->insertOrIgnore([
                'device_id' => 'esp32-scanner-02',
                'nama_device' => 'ESP32 Multifungsi Pos RW 19',
                'lokasi' => 'Pos RT 06 / RW 19',
                'id_fungsi' => $regFuncId,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('iot_koperasi_scans') && Schema::hasColumn('iot_koperasi_scans', 'kode_fungsi')) {
            Schema::table('iot_koperasi_scans', function (Blueprint $table) {
                $table->dropColumn('kode_fungsi');
            });
        }
        Schema::dropIfExists('iot_devices');
        Schema::dropIfExists('iot_functions');
    }
};
