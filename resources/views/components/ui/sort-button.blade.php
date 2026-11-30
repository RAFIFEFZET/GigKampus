@props(['field'])
@php
    $table = app('livewire')->current();
    $active = $table->effectiveSortField === $field;
    $descending = $active && $table->effectiveSortDirection === 'desc';
@endphp
<button type="button" wire:click="sortBy('{{ $field }}')" class="admin-sort" data-active="{{ (int) $active }}">
    {{ $slot }}
    <svg viewBox="0 0 16 16" width="13" height="13" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.6">
        @unless($descending)<path d="m4 7 4-4 4 4"/>@endunless
        @if(!$active || $descending)<path d="m4 9 4 4 4-4"/>@endif
    </svg>
    @if($active)<span class="sr-only">{{ $descending ? 'diurutkan menurun' : 'diurutkan menaik' }}</span>@endif
</button>
