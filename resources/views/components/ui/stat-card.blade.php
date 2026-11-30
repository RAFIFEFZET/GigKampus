@props(['label', 'value', 'href', 'detail' => null, 'money' => false])

<a {{ $attributes->class(['admin-stat', 'admin-stat-money' => $money]) }} href="{{ $href }}">
    <span class="admin-stat-label">{{ $label }}</span>
    <strong>{{ $money ? 'Rp' : '' }}{{ number_format($value, 0, ',', '.') }}</strong>
    @if ($detail)<small>{{ $detail }}</small>@endif
    <x-ui.admin-icon name="arrow" class="admin-stat-arrow"/>
</a>
