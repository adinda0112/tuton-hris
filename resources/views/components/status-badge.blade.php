@props(['active', 'yes' => 'Aktif', 'no' => 'Nonaktif'])
<span @class(['status-badge', 'status-active' => $active])>{{ $active ? $yes : $no }}</span>
