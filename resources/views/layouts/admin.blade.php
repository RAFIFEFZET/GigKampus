<!doctype html>
<html lang="id">
<head>
    @include('layouts.partials.head')
</head>
<body class="admin-workspace" x-data="{ drawer: false }" x-on:keydown.escape.window="drawer = false"
    x-on:resize.window="if (window.matchMedia('(min-width: 64rem)').matches) drawer = false">
    <a class="admin-skip" href="#admin-content">Lewati navigasi</a>
    <div class="admin-frame">
        <div class="admin-scrim" x-cloak :class="{ 'is-open': drawer }" x-on:click="drawer = false" aria-hidden="true"></div>
        <aside id="admin-navigation" class="admin-rail" :class="{ 'is-open': drawer }" x-trap.inert.noscroll="drawer"
            :role="drawer ? 'dialog' : null" :aria-modal="drawer ? 'true' : null" aria-label="Menu admin">
            <div class="admin-rail-head">
                <a class="brand" href="{{ route('admin.index') }}">
                    <img src="{{ asset('design/logo.svg') }}" alt=""> GigKampus <span>Admin</span>
                </a>
                <button type="button" class="admin-mobile-button" aria-label="Tutup menu admin" x-on:click="drawer = false">
                    <x-ui.admin-icon name="close"/>
                </button>
            </div>
            <livewire:admin.sidebar :current-route="request()->route()->getName()"/>
            <a class="admin-market-link" href="{{ route('home') }}">Buka marketplace <x-ui.admin-icon name="arrow"/></a>
        </aside>
        <div class="admin-canvas">
            <header class="admin-topbar">
                <button type="button" class="admin-mobile-button" aria-label="Buka menu admin" aria-controls="admin-navigation"
                    x-bind:aria-expanded="drawer.toString()" x-on:click="drawer = true"><x-ui.admin-icon name="menu"/></button>
                <x-ui.breadcrumbs :title="trim($__env->yieldContent('title', 'Dashboard'))"/>
                <details class="account-menu admin-account">
                    <summary aria-label="Menu akun admin"><x-ui.avatar :user="auth('admin')->user()"/>
                        <span>{{ auth('admin')->user()->name }}</span>
                    </summary>
                    <div class="account-menu-panel">
                        <form action="{{ route('logout') }}" method="post">@csrf<button type="submit">Keluar</button></form>
                    </div>
                </details>
            </header>
            <main id="admin-content" tabindex="-1" class="admin-content stack">
                @include('layouts.partials.messages')
                @yield('content')
            </main>
        </div>
    </div>
    @livewireScripts
</body>
</html>
