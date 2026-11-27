@props(['value' => null, 'short' => false])
{{ $value ? \Carbon\CarbonImmutable::parse($value, 'UTC')->setTimezone('Asia/Jakarta')->format($short ? 'H:i' : 'd/m/Y H:i') : '—' }}
