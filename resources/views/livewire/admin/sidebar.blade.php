<nav class="admin-nav" aria-label="Navigasi admin" wire:poll.30s.visible x-data x-on:gigkampus:counts.window="$wire.$refresh()">
    @foreach ($groups as $group => $links)
        <section aria-label="{{ $group }}">
            <h2>{{ $group }}</h2>
            @foreach ($links as $route => $item)
                <a href="{{ route($route) }}" @if ($route === $activeRoute) aria-current="page" @endif>
                    <x-ui.admin-icon :name="$item[1]"/>
                    <span>{{ $item[0] }}</span>
                    @if (isset($item[2]) && $counts[$item[2]] > 0)
                        <span class="admin-nav-count">{{ number_format($counts[$item[2]], 0, ',', '.') }}</span>
                    @endif
                </a>
            @endforeach
        </section>
    @endforeach
</nav>
