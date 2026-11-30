@props(['title'])

@php
    $route = request()->route()->getName();
    $section = \App\Livewire\Admin\Sidebar::sectionRoute($route);
    $links = array_merge(...array_values(\App\Livewire\Admin\Sidebar::GROUPS));
@endphp

<nav aria-label="Breadcrumb" class="admin-breadcrumbs">
    <ol>
        @unless ($route === 'admin.index')
            <li><a href="{{ route('admin.index') }}">Dashboard Admin</a><x-ui.admin-icon name="chevron"/></li>
        @endunless
        @if ($section !== $route && isset($links[$section]))
            <li><a href="{{ route($section) }}">{{ $links[$section][0] }}</a><x-ui.admin-icon name="chevron"/></li>
        @endif
        <li aria-current="page">{{ $title }}</li>
    </ol>
</nav>
