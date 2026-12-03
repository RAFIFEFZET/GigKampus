@props(['placeholder' => 'Cari…'])
@php($table = app('livewire')->current())
<div {{ $attributes->class('admin-table-toolbar') }}>
    <label class="admin-table-search">
        <span>Cari</span>
        <input type="search" wire:model.live.debounce.350ms="search" placeholder="{{ $placeholder }}">
    </label>
    {{ $slot }}
    <button type="button" class="admin-reset" wire:click="resetFilters"
        @disabled(! $table->activeFilterCount && $table->search === '')>
        Reset <span aria-label="{{ $table->activeFilterCount }} filter aktif">{{ $table->activeFilterCount }}</span>
    </button>
</div>
