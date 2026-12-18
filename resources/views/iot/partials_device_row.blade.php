<tr>
    <td>
        <div class="fw-bold text-dark">{{ $dev->nama_device }}</div>
        <span class="badge bg-dark font-monospace">{{ $dev->device_id }}</span>
    </td>
    <td class="text-muted">{{ $dev->lokasi ?? '-' }}</td>
    <td>
        @if($isOnlineRow)
            <span class="badge bg-success rounded-pill"><i class="fa-solid fa-circle me-1" style="font-size: 0.55rem;"></i>ONLINE</span>
        @elseif(!$dev->is_active)
            <span class="badge bg-danger rounded-pill">DINONAKTIFKAN</span>
        @else
            <span class="badge bg-secondary rounded-pill">OFFLINE</span>
        @endif
        <div class="font-monospace text-muted mt-1" style="font-size: 0.72rem;">
            IP: {{ $dev->ip_address ?? '-' }} • {{ $dev->last_seen_at ? $dev->last_seen_at->format('H:i:s') : '-' }}
        </div>
    </td>
    <td>
        <form action="{{ route('admin.iot.devices.switch', $dev->id) }}" method="POST">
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
