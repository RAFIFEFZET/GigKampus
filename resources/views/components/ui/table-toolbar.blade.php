@props(['placeholder' => 'Cari data…'])
@php($table = app('livewire')->current())
<div {{ $attributes->class('admin-table-toolbar') }}>
    <label class="admin-table-search">
        <span>Pencarian</span>
        <input type="search" wire:model.live.debounce.350ms="search" placeholder="{{ $placeholder }}">
    </label>
    {{ $slot }}
    <button type="button" class="admin-reset" wire:click="resetFilters"
        @disabled(! $table->activeFilterCount && $table->search === '')>
        Reset Filter <span>{{ $table->activeFilterCount }}</span>
    </button>
</div>
