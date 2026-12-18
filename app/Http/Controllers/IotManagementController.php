<?php

namespace App\Http\Controllers;

use App\Models\IotDevice;
use App\Models\IotFunction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class IotManagementController extends Controller
{
    /**
     * Halaman Terpisah: Pendataan Device IoT (Online vs Offline Terpisah - Khusus Admin)
     */
    public function devicesIndex()
    {
        $devices = IotDevice::with('fungsi')->orderBy('id')->get();
        $onlineDevices = $devices->filter(fn ($d) => $d->is_active && $d->is_online)->values();
        $offlineDevices = $devices->filter(fn ($d) => !$d->is_active || !$d->is_online)->values();
        $functions = IotFunction::where('is_active', true)->orderBy('id')->get();
        $detectedNewDevices = Cache::get('unregistered_iot_devices', []);

        return view('iot.devices', compact(
            'devices',
            'onlineDevices',
            'offlineDevices',
            'functions',
            'detectedNewDevices'
        ));
    }

    /**
     * Halaman Terpisah: Pendataan Master Fungsi IoT (Khusus Admin)
     */
    public function functionsIndex()
    {
        $functions = IotFunction::with(['devices' => fn ($q) => $q->orderBy('id')])->orderBy('id')->get();
        return view('iot.functions', compact('functions'));
    }

    /**
     * Tambah Device IoT ESP32 Baru (Khusus Admin)
     */
    public function storeDevice(Request $request)
    {
        $validated = $request->validate([
            'device_id' => 'required|string|max:100|unique:iot_devices,device_id',
            'nama_device' => 'required|string|max:100',
            'lokasi' => 'nullable|string|max:150',
            'id_fungsi' => 'required|exists:iot_functions,id',
            'is_active' => 'nullable|boolean',
        ]);

        $device = IotDevice::create([
            'device_id' => trim($validated['device_id']),
            'nama_device' => trim($validated['nama_device']),
            'lokasi' => $validated['lokasi'] ?? null,
            'id_fungsi' => $validated['id_fungsi'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        // Bersihkan dari daftar deteksi device baru jika ada
        $unknown = Cache::get('unregistered_iot_devices', []);
        if (isset($unknown[$device->device_id])) {
            unset($unknown[$device->device_id]);
            Cache::put('unregistered_iot_devices', $unknown, now()->addMinutes(10));
        }

        return back()->with('success', "Device IoT [{$device->device_id}] berhasil didaftarkan.");
    }

    /**
     * Perbarui Data Device IoT (Khusus Admin)
     */
    public function updateDevice(Request $request, $id)
    {
        $device = IotDevice::findOrFail($id);

        $validated = $request->validate([
            'device_id' => 'required|string|max:100|unique:iot_devices,device_id,' . $device->id,
            'nama_device' => 'required|string|max:100',
            'lokasi' => 'nullable|string|max:150',
            'id_fungsi' => 'required|exists:iot_functions,id',
            'is_active' => 'nullable|boolean',
        ]);

        $device->update([
            'device_id' => trim($validated['device_id']),
            'nama_device' => trim($validated['nama_device']),
            'lokasi' => $validated['lokasi'] ?? null,
            'id_fungsi' => $validated['id_fungsi'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', "Data device [{$device->nama_device}] berhasil diperbarui.");
    }

    /**
     * Switch Cepat Fungsi Aktif Device (Multifungsi - Khusus Admin)
     */
    public function switchDeviceFunction(Request $request, $id)
    {
        $device = IotDevice::findOrFail($id);

        $validated = $request->validate([
            'id_fungsi' => 'required|exists:iot_functions,id',
        ]);

        $fungsi = IotFunction::findOrFail($validated['id_fungsi']);
        $device->update(['id_fungsi' => $fungsi->id]);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => "Fungsi device {$device->nama_device} diubah menjadi {$fungsi->nama_fungsi}.",
                'device_id' => $device->device_id,
                'kode_fungsi' => $fungsi->kode_fungsi,
                'nama_fungsi' => $fungsi->nama_fungsi,
            ]);
        }

        return back()->with('success', "Fungsi alat [{$device->nama_device}] berhasil diubah ke: {$fungsi->nama_fungsi}.");
    }

    /**
     * Hapus Device IoT (Khusus Admin)
     */
    public function destroyDevice($id)
    {
        $device = IotDevice::findOrFail($id);
        $name = $device->nama_device;
        $device->delete();

        return back()->with('success', "Device IoT [{$name}] berhasil dihapus.");
    }

    /**
     * Tambah Master Fungsi IoT Baru (Khusus Admin)
     */
    public function storeFunction(Request $request)
    {
        $validated = $request->validate([
            'kode_fungsi' => 'required|string|max:50|unique:iot_functions,kode_fungsi',
            'nama_fungsi' => 'required|string|max:100',
            'deskripsi' => 'nullable|string|max:500',
        ]);

        $kode = strtoupper(preg_replace('/[^a-zA-Z0-9_]/', '_', trim($validated['kode_fungsi'])));

        if (IotFunction::where('kode_fungsi', $kode)->exists()) {
            return back()->with('error', "Kode fungsi {$kode} sudah terdaftar.");
        }

        $fn = IotFunction::create([
            'kode_fungsi' => $kode,
            'nama_fungsi' => trim($validated['nama_fungsi']),
            'deskripsi' => $validated['deskripsi'] ?? null,
            'butuh_kartu_terdaftar' => $request->boolean('butuh_kartu_terdaftar'),
            'is_active' => true,
        ]);

        return back()->with('success', "Fungsi IoT [{$fn->nama_fungsi}] berhasil ditambahkan.");
    }

    /**
     * Perbarui Master Fungsi IoT (Khusus Admin)
     */
    public function updateFunction(Request $request, $id)
    {
        $fn = IotFunction::findOrFail($id);

        $validated = $request->validate([
            'nama_fungsi' => 'required|string|max:100',
            'deskripsi' => 'nullable|string|max:500',
        ]);

        $fn->update([
            'nama_fungsi' => trim($validated['nama_fungsi']),
            'deskripsi' => $validated['deskripsi'] ?? null,
            'butuh_kartu_terdaftar' => $request->boolean('butuh_kartu_terdaftar'),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', "Fungsi IoT [{$fn->nama_fungsi}] berhasil diperbarui.");
    }

    /**
     * Hapus Master Fungsi IoT (Khusus Admin)
     */
    public function destroyFunction($id)
    {
        $fn = IotFunction::findOrFail($id);

        if ($fn->devices()->exists()) {
            return back()->with('error', "Fungsi [{$fn->nama_fungsi}] masih dipakai oleh device aktif. Pindahkan fungsi device terlebih dahulu.");
        }

        $name = $fn->nama_fungsi;
        $fn->delete();

        return back()->with('success', "Fungsi IoT [{$name}] berhasil dihapus.");
    }
}

