<x-office-layout title="Audit log">
    <p class="page-intro">Riwayat perubahan akun dan konfigurasi perusahaan.</p>
    <form method="GET" class="toolbar"><label>Cari aktivitas <x-text-input name="q" type="search" :value="$search" /></label><button class="btn btn-outline">Cari</button></form>
    <div class="table-surface"><table class="w-full text-left text-sm">
        <thead><tr><th>Waktu WIB</th><th>Pelaku</th><th>Aktivitas</th><th>Target</th></tr></thead>
        <tbody>
            @forelse ($records as $record)
                <tr><td>{{ $record->occurred_at->copy()->setTimezone('Asia/Jakarta')->format('d/m/Y H:i') }}</td><td>{{ $record->actor?->name ?? 'Sistem' }}</td>
                <td>{{ $record->activity }}</td><td>{{ $record->target_type }} #{{ $record->target_id }}</td></tr>
            @empty <tr><td colspan="4" class="empty-state">Tidak ada aktivitas yang sesuai.</td></tr> @endforelse
        </tbody>
    </table></div>
    <p class="result-count">{{ $records->total() }} hasil</p>
    {{ $records->links('office.pagination') }}
</x-office-layout>
