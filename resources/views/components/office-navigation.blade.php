@props(['groups'])
<nav aria-label="Navigasi office" class="space-y-5">
    @foreach ($groups as $group => $links)
        @if ($links)
            <section>
                <p class="nav-group">{{ $group }}</p>
                @foreach ($links as [$route, $label, $icon])
                    @php($active = request()->routeIs(substr_count($route, '.') > 1 ? substr($route, 0, strrpos($route, '.')).'.*' : $route))
                    @if ($route === 'office.dashboard') @php($active = request()->routeIs($route)) @endif
                    <a class="nav-item" href="{{ route($route) }}" title="{{ $label }}" @if($active) aria-current="page" @endif>
                        <x-hr-icon :name="$icon" /><span class="nav-label">{{ $label }}</span>
                    </a>
                @endforeach
            </section>
        @endif
    @endforeach
</nav>
