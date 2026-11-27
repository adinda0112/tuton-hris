<x-office-layout :title="$label">
    <p class="page-intro">{{ $prefix === 'office.locations' ? 'Kelola lokasi penugasan dan konfigurasi radius.' : 'Kelola jam kerja, istirahat, dan toleransi keterlambatan.' }}</p>
    <form method="GET" class="toolbar">
        <label>Cari nama atau kode <x-text-input type="search" name="q" :value="$search" /></label>
        <label>Status <select name="status"><option value="">Semua</option><option value="active" @selected($status === 'active')>Aktif</option><option value="inactive" @selected($status === 'inactive')>Nonaktif</option></select></label>
        <button class="btn btn-outline">Terapkan</button>
        <a class="btn btn-primary sm:ml-auto" href="{{ route($prefix.'.create') }}">Tambah {{ strtolower($label) }}</a>
    </form>
    <div class="table-surface">
        <table class="w-full text-left text-sm"><thead><tr><th>Kode</th><th>Nama</th><th>Informasi</th><th>Jadwal</th><th>Status</th><th>Tindakan</th></tr></thead>
        <tbody>
        @forelse ($records as $record)
            <tr><td>{{ $record->code }}</td><td class="font-semibold">{{ $record->name }}</td>
                <td>@if ($record instanceof \App\Models\WorkLocation) {{ \App\Models\WorkLocation::TYPES[$record->location_type] }}
                    @else {{ substr($record->start_time, 0, 5) }}–{{ substr($record->end_time, 0, 5) }} WIB{{ $record->is_overnight ? ' (+1 hari)' : '' }} @endif</td>
                <td>{{ $record->schedules_count }}</td><td><x-status-badge :active="$record->is_active" /></td>
                <td><a class="action-link" href="{{ route($prefix.'.edit', $record) }}">Ubah</a></td></tr>
        @empty
            <tr><td colspan="6" class="empty-state">Tidak ada data yang sesuai.</td></tr>
        @endforelse
        </tbody></table>
    </div>
    <p class="result-count">{{ $records->total() }} hasil</p>
    {{ $records->links('office.pagination') }}
</x-office-layout>
