<?php

namespace App\Http\Controllers;

use App\Models\BankWargaRekening;
use App\Models\IotDevice;
use App\Models\IotFunction;
use App\Models\IotKoperasiScan;
use App\Models\KoperasiAnggota;
use App\Models\Tagihan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class RfidController extends Controller
{
    /**
     * Normalisasi UID kartu (hapus spasi, titik dua, dash, ubah ke UPPERCASE)
     */
    private function normalizeUid(?string $raw): ?string
    {
        if (!$raw) return null;
        $clean = strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', $raw));
        return !empty($clean) ? $clean : null;
    }

    /**
     * Catat device yang belum terdaftar agar Admin bisa mendaftarkannya dengan 1 klik
     */
    private function rememberUnknownDevice(string $deviceId, ?string $ip = null): void
    {
        if (empty($deviceId)) return;
        $unknown = Cache::get('unregistered_iot_devices', []);
        $unknown[$deviceId] = [
            'device_id' => $deviceId,
            'ip' => $ip,
            'last_seen' => now()->format('H:i:s'),
        ];
        Cache::put('unregistered_iot_devices', $unknown, now()->addMinutes(10));
    }

    /**
     * Pemroses terpusat untuk tap kartu RFID multifungsi berdasarkan konfigurasi Device & Fungsi di database
     */
    private function processCardTap(string $cleanUid, string $deviceId): array
    {
        $device = null;
        if (Schema::hasTable('iot_devices')) {
            $device = IotDevice::with('fungsi')->where('device_id', $deviceId)->first();
        }

        if ($device) {
            if (!$device->is_active) {
                return [
                    'blocked' => true,
                    'message' => "Perangkat IoT [{$deviceId}] sedang dinonaktifkan oleh Admin.",
                ];
            }
            $device->update(['last_seen_at' => now()]);
            $kodeFungsi = $device->fungsi?->kode_fungsi ?? 'REGISTER_EKTP';
            $namaFungsi = $device->fungsi?->nama_fungsi ?? 'Pendaftaran e-KTP & Bank Warga';
            $butuhTerdaftar = $device->fungsi ? (bool) $device->fungsi->butuh_kartu_terdaftar : false;
        } else {
            $this->rememberUnknownDevice($deviceId);
            $isPortalName = str_contains(strtolower($deviceId), 'portal') || str_contains(strtolower($deviceId), 'gerbang');
            $kodeFungsi = $isPortalName ? 'PORTAL_GERBANG' : 'REGISTER_EKTP';
            $namaFungsi = $isPortalName ? 'Sensor Portal Gerbang Perumahan' : 'Pendaftaran e-KTP & Bank Warga';
            $butuhTerdaftar = $isPortalName;
        }

        $user = User::where('rfid_uid', $cleanUid)->first();

        $scanInfo = [
            'rfid_uid' => $cleanUid,
            'device_id' => $deviceId,
            'kode_fungsi' => $kodeFungsi,
            'nama_fungsi' => $namaFungsi,
            'scanned_at' => now()->toIso8601String(),
            'scanned_time' => now()->format('H:i:s'),
            'registered' => (bool) $user,
            'user_nama' => $user ? $user->nama : null,
            'user_nik' => $user ? $user->nik : null,
            'user_id' => $user ? $user->id : null,
        ];
        Cache::put('last_rfid_uid', $cleanUid, 30);
        Cache::put('latest_rfid_scan', $scanInfo, now()->addMinutes(5));

        if (Schema::hasTable('iot_koperasi_scans')) {
            try {
                $payloadLog = [
                    'device_id' => $deviceId,
                    'nik' => $user ? $user->nik : null,
                    'rfid_uid' => $cleanUid,
                    'id_user' => $user ? $user->id : null,
                    'status' => $user ? 'processed' : 'unregistered',
                    'scanned_at' => now(),
                ];
                if (Schema::hasColumn('iot_koperasi_scans', 'kode_fungsi')) {
                    $payloadLog['kode_fungsi'] = $kodeFungsi;
                }
                IotKoperasiScan::create($payloadLog);
            } catch (\Throwable $e) {
            }
        }

        $saldoBankWarga = 0;
        $nomorRekening = '-';
        $tunggakanIuran = 0;
        $isKoperasiAktif = false;

        if ($user) {
            if (Schema::hasTable('bank_warga_rekening')) {
                $rek = BankWargaRekening::getOrCreateForUser($user, 'iot_tap_ktp');
                if (empty($rek->rfid_uid)) {
                    $rek->update(['rfid_uid' => $cleanUid]);
                }
                $saldoBankWarga = (float) $rek->saldo;
                $nomorRekening = $rek->nomor_rekening;
            }
            if (Schema::hasTable('tagihan')) {
                $tunggakanIuran = Tagihan::where('id_user', $user->id)
                    ->where('status_bayar', 'Belum Lunas')
                    ->count();
            }
            if (Schema::hasTable('koperasi_anggota')) {
                $isKoperasiAktif = KoperasiAnggota::where('id_user', $user->id)->where('status', 'aktif')->exists();
            }
        }

        $accessGranted = $butuhTerdaftar ? (bool) $user : true;
        $bukaPortal = ($kodeFungsi === 'PORTAL_GERBANG') && (bool) $user;

        return [
            'blocked' => false,
            'uid' => $cleanUid,
            'device_id' => $deviceId,
            'kode_fungsi' => $kodeFungsi,
            'nama_fungsi' => $namaFungsi,
            'butuh_terdaftar' => $butuhTerdaftar,
            'user' => $user,
            'registered' => (bool) $user,
            'access_granted' => $accessGranted,
            'buka_portal' => $bukaPortal,
            'akses_portal' => $user ? 'DIIZINKAN' : 'DITOLAK',
            'saldo_bank_warga' => $saldoBankWarga,
            'nomor_rekening' => $nomorRekening,
            'tunggakan_iuran' => $tunggakanIuran,
            'koperasi_aktif' => $isKoperasiAktif,
        ];
    }

    /**
     * Endpoint API Utama untuk ESP32 RC-522 saat Kartu Ditap
     * Method: POST /api/iot/rfid/tap
     */
    public function apiTap(Request $request)
    {
        $rawUid = $request->input('rfid_uid') ?? $request->input('uid');
        $deviceId = $request->input('device_id', 'ESP32-RC522');
        $cleanUid = $this->normalizeUid($rawUid);

        if (!$cleanUid) {
            return response()->json([
                'status' => 'error',
                'message' => 'Parameter rfid_uid tidak valid atau kosong.',
            ], 400);
        }

        $res = $this->processCardTap($cleanUid, $deviceId);
        if (!empty($res['blocked'])) {
            return response()->json([
                'status' => 'denied',
                'access_granted' => false,
                'buka_portal' => false,
                'message' => $res['message'],
            ], 403);
        }

        $user = $res['user'];
        if ($user) {
            return response()->json([
                'status' => 'success',
                'registered' => true,
                'fungsi_aktif' => $res['kode_fungsi'],
                'nama_fungsi' => $res['nama_fungsi'],
                'access_granted' => true,
                'buka_portal' => $res['buka_portal'] || $res['kode_fungsi'] === 'REGISTER_EKTP',
                'akses_portal' => 'DIIZINKAN',
                'message' => "[{$res['nama_fungsi']}] Kartu terverifikasi milik warga: {$user->nama}",
                'rfid_uid' => $cleanUid,
                'data' => [
                    'user_id' => $user->id,
                    'nama' => $user->nama,
                    'nik' => $user->nik,
                    'no_kk' => $user->no_kk,
                    'rt' => $user->rt,
                    'rw' => $user->rw,
                    'role' => $user->role,
                    'status_keluarga' => $user->status_keluarga,
                    'nomor_rekening' => $res['nomor_rekening'],
                    'saldo_bank_warga' => $res['saldo_bank_warga'],
                    'saldo_bank_warga_format' => 'Rp ' . number_format($res['saldo_bank_warga'], 0, ',', '.'),
                    'tagihan_belum_lunas' => $res['tunggakan_iuran'],
                    'koperasi_aktif' => $res['koperasi_aktif'],
                    'scanned_at' => now()->toIso8601String(),
                ],
            ], 200);
        }

        return response()->json([
            'status' => 'denied',
            'registered' => false,
            'fungsi_aktif' => $res['kode_fungsi'],
            'nama_fungsi' => $res['nama_fungsi'],
            'access_granted' => false,
            'buka_portal' => false,
            'akses_portal' => 'DITOLAK',
            'message' => "AKSES DITOLAK! Kartu e-KTP UID {$cleanUid} belum terdaftar di akun warga E-RW.",
            'rfid_uid' => $cleanUid,
            'device_id' => $deviceId,
            'hint' => 'Bawa e-KTP ke Pos RT/Admin untuk didaftarkan melalui Portal IoT.',
        ], 403);
    }

    /**
     * Endpoint untuk cek scan kartu terakhir (Polled oleh antarmuka Web UI)
     * Method: GET /api/iot/rfid/latest
     */
    public function latestScan()
    {
        $scan = Cache::get('latest_rfid_scan');
        if (!$scan) {
            return response()->json([
                'status' => 'empty',
                'message' => 'Belum ada kartu yang ditap dalam 5 menit terakhir.',
            ]);
        }

        return response()->json([
            'status' => 'available',
            'data' => $scan,
        ]);
    }

    /**
     * Endpoint API untuk Menghubungkan (Pairing) Kartu ke Warga
     * Method: POST /api/iot/rfid/pair
     */
    public function apiPair(Request $request)
    {
        $rawUid = $request->input('rfid_uid');
        $userId = $request->input('user_id');
        $nik = $request->input('nik');

        $cleanUid = $this->normalizeUid($rawUid);
        if (!$cleanUid) {
            return response()->json(['status' => 'error', 'message' => 'UID kartu tidak valid.'], 400);
        }

        $user = null;
        if ($userId) {
            $user = User::find($userId);
        } elseif ($nik) {
            $user = User::where('nik', $nik)->first();
        }

        if (!$user) {
            return response()->json(['status' => 'error', 'message' => 'Data warga tidak ditemukan.'], 404);
        }

        // Lepas UID jika sebelumnya dipakai orang lain
        User::where('rfid_uid', $cleanUid)->where('id', '!=', $user->id)->update(['rfid_uid' => null]);

        $user->update(['rfid_uid' => $cleanUid]);

        // Sinkronkan ke rekening Bank Warga jika ada
        if (Schema::hasTable('bank_warga_rekening')) {
            BankWargaRekening::where('id_user', $user->id)->update(['rfid_uid' => $cleanUid]);
        }

        // Hapus cache scan terakhir agar UI tidak looping pairing
        Cache::forget('latest_rfid_scan');

        return response()->json([
            'status' => 'success',
            'message' => "Kartu RFID UID {$cleanUid} berhasil dihubungkan ke warga {$user->nama}.",
            'data' => [
                'user_id' => $user->id,
                'nama' => $user->nama,
                'rfid_uid' => $user->rfid_uid,
            ],
        ]);
    }

    /**
     * Endpoint Web Admin untuk update / hubungkan / lepas kartu RFID warga
     * Method: POST /warga/{id}/rfid
     */
    public function updateRfid(Request $request, $id)
    {
        $user = User::findOrFail($id);
        $rawUid = $request->input('rfid_uid');
        $cleanUid = $this->normalizeUid($rawUid);

        // Jika UID diisi, pastikan tidak dobel dengan warga lain
        if ($cleanUid) {
            User::where('rfid_uid', $cleanUid)->where('id', '!=', $user->id)->update(['rfid_uid' => null]);
            $user->update(['rfid_uid' => $cleanUid]);

            if (Schema::hasTable('bank_warga_rekening')) {
                BankWargaRekening::where('id_user', $user->id)->update(['rfid_uid' => $cleanUid]);
            }

            Cache::forget('latest_rfid_scan');

            return back()->with('success', "Kartu RFID UID [ {$cleanUid} ] berhasil dihubungkan ke warga {$user->nama}!");
        } else {
            // Lepas kartu
            $user->update(['rfid_uid' => null]);
            if (Schema::hasTable('bank_warga_rekening')) {
                BankWargaRekening::where('id_user', $user->id)->update(['rfid_uid' => null]);
            }

            return back()->with('success', "Kartu RFID warga {$user->nama} berhasil dilepas.");
        }
    }

    /**
     * Self-Pairing e-KTP untuk user yang sedang login
     * Method: POST /profil/rfid/pair
     */
    public function pairSelf(Request $request)
    {
        $user = auth()->user();
        $cleanUid = $this->normalizeUid($request->input('rfid_uid'));

        if (!$cleanUid) {
            return response()->json([
                'status' => 'error',
                'message' => 'UID kartu e-KTP tidak valid.',
            ], 400);
        }

        // Proteksi: Tolak jika UID sudah terdaftar pada warga lain
        $existingOwner = User::where('rfid_uid', $cleanUid)
            ->where('id', '!=', $user->id)
            ->first();

        if ($existingOwner) {
            return response()->json([
                'status' => 'error',
                'message' => "Kartu e-KTP UID {$cleanUid} sudah terdaftar atas nama warga lain ({$existingOwner->nama}).",
            ], 409);
        }

        $user->update(['rfid_uid' => $cleanUid]);

        if (Schema::hasTable('bank_warga_rekening')) {
            BankWargaRekening::where('id_user', $user->id)->update(['rfid_uid' => $cleanUid]);
        }

        Cache::forget('latest_rfid_scan');

        return response()->json([
            'status' => 'success',
            'message' => "e-KTP UID {$cleanUid} berhasil didaftarkan ke akun {$user->nama}.",
            'rfid_uid' => $cleanUid,
        ]);
    }

    /**
     * Lepas kartu e-KTP dari user yang sedang login
     * Method: POST /profil/rfid/unbind
     */
    public function unbindSelf()
    {
        $user = auth()->user();
        $user->update(['rfid_uid' => null]);

        if (Schema::hasTable('bank_warga_rekening')) {
            BankWargaRekening::where('id_user', $user->id)->update(['rfid_uid' => null]);
        }

        return back()->with('success', 'Kartu e-KTP berhasil dilepas dari akun Anda.');
    }

    /**
     * Validasi keamanan header X-Device-Key atau Authorization Bearer untuk ESP32 Kelompok
     */
    private function isValidDeviceKey(Request $request): bool
    {
        $expectedKey = 'smartrw-rfid-device';
        $headerKey = $request->header('X-Device-Key');
        $bearerToken = $request->bearerToken();

        return $headerKey === $expectedKey || $bearerToken === $expectedKey;
    }

    /**
     * Endpoint API ESP32 Kelompok: POST /api/rfid/tap
     */
    public function tap(Request $request)
    {
        if (!$this->isValidDeviceKey($request)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized: X-Device-Key atau Bearer token tidak valid.',
            ], 401);
        }

        $request->validate([
            'uid' => 'required|string',
            'device_id' => 'nullable|string',
        ]);

        $uid = $this->normalizeUid((string) $request->input('uid'));
        $deviceId = $request->input('device_id', 'esp32-scanner');

        if (!$uid) {
            return response()->json([
                'success' => false,
                'message' => 'Format UID tidak valid.',
            ], 422);
        }

        $res = $this->processCardTap($uid, $deviceId);
        if (!empty($res['blocked'])) {
            return response()->json([
                'success' => false,
                'message' => $res['message'],
            ], 403);
        }

        $user = $res['user'];

        return response()->json([
            'success' => true,
            'message' => $user
                ? "[{$res['nama_fungsi']}] Kartu berhasil dibaca ({$user->nama})"
                : "[{$res['nama_fungsi']}] Kartu berhasil dibaca",
            'uid' => $uid,
            'device_id' => $deviceId,
            'fungsi_aktif' => $res['kode_fungsi'],
            'nama_fungsi' => $res['nama_fungsi'],
            'registered' => $res['registered'],
            'access_granted' => $res['access_granted'],
            'buka_portal' => $res['buka_portal'],
            'akses_portal' => $res['akses_portal'],
            'user' => $user ? [
                'id' => $user->id,
                'nama' => $user->nama,
                'nik' => $user->nik,
                'rt' => $user->rt,
                'rw' => $user->rw,
                'nomor_rekening' => $res['nomor_rekening'],
                'saldo_bank_warga' => $res['saldo_bank_warga'],
                'tagihan_belum_lunas' => $res['tunggakan_iuran'],
            ] : null,
        ], 200);
    }

    /**
     * Endpoint API ESP32 Kelompok: POST /api/rfid/heartbeat
     */
    public function heartbeat(Request $request)
    {
        if (!$this->isValidDeviceKey($request)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized: X-Device-Key atau Bearer token tidak valid.',
            ], 401);
        }

        $deviceId = (string) $request->input('device_id', 'esp32-scanner');
        $ip = $request->input('ip');

        Cache::put('rfid_device_online', true, 15);
        Cache::put('rfid_device_info', [
            'device_id' => $deviceId,
            'ip' => $ip,
            'last_seen' => now()->toIso8601String(),
        ], 15);

        $fungsiAktif = null;
        if (Schema::hasTable('iot_devices')) {
            $device = IotDevice::with('fungsi')->where('device_id', $deviceId)->first();
            if ($device) {
                $device->update([
                    'ip_address' => $ip ?: $device->ip_address,
                    'last_seen_at' => now(),
                ]);
                $fungsiAktif = [
                    'kode_fungsi' => $device->fungsi?->kode_fungsi,
                    'nama_fungsi' => $device->fungsi?->nama_fungsi,
                    'is_active' => $device->is_active,
                ];
            } else {
                $this->rememberUnknownDevice($deviceId, $ip);
            }
        }

        return response()->json([
            'status' => 'online',
            'device_id' => $deviceId,
            'fungsi_aktif' => $fungsiAktif,
        ], 200);
    }

    /**
     * Halaman Portal IoT & Daftar RFID Real-Time
     * Method: GET /portal-iot
     */
    public function portalIot()
    {
        $user = auth()->user();
        $isAdmin = $user->isAdmin();

        $wargaList = $isAdmin
            ? User::orderBy('nama')->get(['id', 'nama', 'nik', 'rt', 'rw', 'rfid_uid'])
            : collect();

        $registeredCards = $isAdmin
            ? User::whereNotNull('rfid_uid')->where('rfid_uid', '!=', '')->orderBy('nama')->get(['id', 'nama', 'nik', 'rt', 'rw', 'rfid_uid'])
            : ($user->rfid_uid ? collect([$user]) : collect());

        $devices = ($isAdmin && Schema::hasTable('iot_devices'))
            ? IotDevice::with('fungsi')->orderBy('id')->get()
            : collect();

        $functions = ($isAdmin && Schema::hasTable('iot_functions'))
            ? IotFunction::orderBy('id')->get()
            : collect();

        $detectedNewDevices = $isAdmin ? Cache::get('unregistered_iot_devices', []) : [];
        $deviceOnline = (bool) Cache::get('rfid_device_online', false);
        $deviceInfo = Cache::get('rfid_device_info', []);
        $recentScans = $this->getRecentScans();

        return view('rfid.portal', compact(
            'user',
            'wargaList',
            'registeredCards',
            'devices',
            'functions',
            'detectedNewDevices',
            'deviceOnline',
            'deviceInfo',
            'recentScans'
        ));
    }

    /**
     * Endpoint JSON Polling Real-Time untuk Portal IoT
     * Method: GET /portal-iot/status
     */
    public function portalStatus()
    {
        $isAdmin = auth()->check() && auth()->user()->isAdmin();
        $latestScan = Cache::get('latest_rfid_scan');
        if (auth()->check() && !$isAdmin && $latestScan) {
            if (!empty($latestScan['registered']) && ($latestScan['user_id'] ?? null) != auth()->id()) {
                $latestScan = null;
            }
        }

        $devicesPayload = [];
        $unknownDevices = [];
        if ($isAdmin && Schema::hasTable('iot_devices')) {
            $devicesPayload = IotDevice::with('fungsi')->orderBy('id')->get()->map(function ($d) {
                return [
                    'id' => $d->id,
                    'device_id' => $d->device_id,
                    'nama_device' => $d->nama_device,
                    'lokasi' => $d->lokasi ?? '-',
                    'ip_address' => $d->ip_address,
                    'is_active' => $d->is_active,
                    'is_online' => $d->is_online,
                    'last_seen' => $d->last_seen_at ? $d->last_seen_at->format('H:i:s') : '-',
                    'id_fungsi' => $d->id_fungsi,
                    'kode_fungsi' => $d->fungsi?->kode_fungsi,
                    'nama_fungsi' => $d->fungsi?->nama_fungsi,
                ];
            })->values();
            $unknownDevices = array_values(Cache::get('unregistered_iot_devices', []));
        }

        return response()->json([
            'device_online' => (bool) Cache::get('rfid_device_online', false),
            'device_info' => Cache::get('rfid_device_info'),
            'latest_scan' => $latestScan,
            'recent_scans' => $this->getRecentScans(),
            'devices' => $devicesPayload,
            'unknown_devices' => $unknownDevices,
        ]);
    }

    /**
     * Admin pairing e-KTP ke warga terpilih via AJAX di Portal IoT
     * Method: POST /portal-iot/pair-warga
     */
    public function adminPairAjax(Request $request)
    {
        $request->validate([
            'rfid_uid' => 'required|string',
            'user_id' => 'required|exists:users,id',
        ]);

        $cleanUid = $this->normalizeUid($request->input('rfid_uid'));
        if (!$cleanUid) {
            return response()->json(['status' => 'error', 'message' => 'UID kartu tidak valid.'], 400);
        }

        $targetUser = User::findOrFail($request->input('user_id'));

        User::where('rfid_uid', $cleanUid)->where('id', '!=', $targetUser->id)->update(['rfid_uid' => null]);
        $targetUser->update(['rfid_uid' => $cleanUid]);

        if (Schema::hasTable('bank_warga_rekening')) {
            BankWargaRekening::where('id_user', $targetUser->id)->update(['rfid_uid' => $cleanUid]);
        }

        Cache::forget('latest_rfid_scan');

        return response()->json([
            'status' => 'success',
            'message' => "Kartu UID {$cleanUid} berhasil didaftarkan ke warga {$targetUser->nama}.",
            'rfid_uid' => $cleanUid,
        ]);
    }

    private function getRecentScans()
    {
        if (!Schema::hasTable('iot_koperasi_scans')) {
            return [];
        }

        $query = IotKoperasiScan::with('user:id,nama,nik,rt,rw')
            ->orderByDesc('scanned_at');

        // Privasi akun warga: hanya tampilkan riwayat tap milik sendiri
        if (auth()->check() && !auth()->user()->isAdmin()) {
            $query->where('id_user', auth()->id());
        }

        return $query->limit(10)
            ->get()
            ->map(function ($row) {
                return [
                    'id' => $row->id,
                    'rfid_uid' => $row->rfid_uid,
                    'device_id' => $row->device_id,
                    'kode_fungsi' => $row->kode_fungsi ?? '-',
                    'status' => $row->status,
                    'id_user' => $row->id_user,
                    'nama' => $row->user ? $row->user->nama : null,
                    'nik' => $row->user ? $row->user->nik : null,
                    'rt_rw' => $row->user ? "RT {$row->user->rt}/RW {$row->user->rw}" : null,
                    'waktu' => $row->scanned_at ? \Carbon\Carbon::parse($row->scanned_at)->format('d/m/Y H:i:s') : '-',
                ];
            })
            ->values();
    }

    /**
     * CRUD Create: Daftarkan / Tambah Kartu RFID baru
     */
    public function storeCard(Request $request)
    {
        $request->validate([
            'rfid_uid' => 'required|string|max:64',
            'user_id' => 'nullable|exists:users,id',
        ]);

        $cleanUid = $this->normalizeUid($request->input('rfid_uid'));
        if (!$cleanUid) {
            return back()->with('error', 'Format UID kartu tidak valid.');
        }

        $targetUser = (auth()->user()->isAdmin() && $request->filled('user_id'))
            ? User::findOrFail($request->input('user_id'))
            : auth()->user();

        $duplicate = User::where('rfid_uid', $cleanUid)->where('id', '!=', $targetUser->id)->first();
        if ($duplicate) {
            return back()->with('error', "UID {$cleanUid} sudah terdaftar milik {$duplicate->nama}.");
        }

        $targetUser->update(['rfid_uid' => $cleanUid]);

        if (Schema::hasTable('bank_warga_rekening')) {
            BankWargaRekening::where('id_user', $targetUser->id)->update(['rfid_uid' => $cleanUid]);
        }

        Cache::forget('latest_rfid_scan');

        return back()->with('success', "Kartu RFID UID [ {$cleanUid} ] berhasil ditambahkan untuk {$targetUser->nama}.");
    }

    /**
     * CRUD Update: Ubah UID Kartu RFID terdaftar
     */
    public function updateCard(Request $request, $id)
    {
        $targetUser = User::findOrFail($id);
        if (!auth()->user()->isAdmin() && auth()->id() !== $targetUser->id) {
            abort(403, 'Anda tidak berhak mengubah kartu warga lain.');
        }

        $request->validate([
            'rfid_uid' => 'required|string|max:64',
        ]);

        $cleanUid = $this->normalizeUid($request->input('rfid_uid'));
        if (!$cleanUid) {
            return back()->with('error', 'Format UID kartu tidak valid.');
        }

        $duplicate = User::where('rfid_uid', $cleanUid)->where('id', '!=', $targetUser->id)->first();
        if ($duplicate) {
            return back()->with('error', "UID {$cleanUid} sudah dipakai oleh {$duplicate->nama}.");
        }

        $targetUser->update(['rfid_uid' => $cleanUid]);

        if (Schema::hasTable('bank_warga_rekening')) {
            BankWargaRekening::where('id_user', $targetUser->id)->update(['rfid_uid' => $cleanUid]);
        }

        Cache::forget('latest_rfid_scan');

        return back()->with('success', "UID Kartu {$targetUser->nama} berhasil diperbarui menjadi [ {$cleanUid} ].");
    }

    /**
     * CRUD Delete: Hapus / Lepas Kartu RFID dari user
     */
    public function destroyCard($id)
    {
        $targetUser = User::findOrFail($id);
        if (!auth()->user()->isAdmin() && auth()->id() !== $targetUser->id) {
            abort(403, 'Anda tidak berhak menghapus kartu warga lain.');
        }

        $targetUser->update(['rfid_uid' => null]);

        if (Schema::hasTable('bank_warga_rekening')) {
            BankWargaRekening::where('id_user', $targetUser->id)->update(['rfid_uid' => null]);
        }

        return back()->with('success', "Kartu RFID milik {$targetUser->nama} berhasil dihapus.");
    }

    /**
     * CRUD Delete: Hapus 1 baris log riwayat tap kartu
     */
    public function destroyScan($id)
    {
        $scan = IotKoperasiScan::findOrFail($id);
        if (!auth()->user()->isAdmin() && $scan->id_user !== auth()->id()) {
            abort(403, 'Anda tidak berhak menghapus riwayat scan ini.');
        }

        $scan->delete();

        return back()->with('success', 'Riwayat tap kartu berhasil dihapus.');
    }
}
