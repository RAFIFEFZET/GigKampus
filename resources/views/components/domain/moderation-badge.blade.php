@props(['status', 'admin' => false])

@php([$label, $tone] = match ($status) {
    \App\Enums\ReportStatus::Pending => [$admin ? 'Pending' : 'Menunggu putusan', 'warning'],
    \App\Enums\ReportStatus::Resolved => ['Diselesaikan', 'success'],
    \App\Enums\ReportStatus::Dismissed => ['Ditolak', 'neutral'],
})
<x-ui.badge :$tone {{ $attributes }}>{{ $label }}</x-ui.badge>
