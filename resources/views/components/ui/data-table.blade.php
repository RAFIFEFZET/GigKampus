@props(['rows'])
<div {{ $attributes->class('admin-data-panel') }}>
    <span class="admin-table-pending" wire:loading.delay role="status">Memuat&hellip;</span>
    <div class="admin-table-scroll" role="region" tabindex="0" aria-label="Tabel hasil">
        <table class="admin-data-table">
            <thead>{{ $head }}</thead>
            <tbody>{{ $slot }}</tbody>
        </table>
    </div>
    <footer class="admin-table-footer">
        <p aria-live="polite">Menampilkan {{ $rows->firstItem() ?? 0 }}–{{ $rows->lastItem() ?? 0 }} dari {{ $rows->total() }} data</p>
        <label>Per halaman
            <select wire:model.live.number="perPage">
                @foreach([10, 25, 50] as $size)<option value="{{ $size }}">{{ $size }}</option>@endforeach
            </select>
        </label>
        <nav aria-label="Halaman tabel">
            <button type="button" wire:click="previousPage" @disabled($rows->onFirstPage()) aria-label="Halaman sebelumnya">‹</button>
            <span>{{ $rows->currentPage() }} / {{ $rows->lastPage() }}</span>
            <button type="button" wire:click="nextPage" @disabled(! $rows->hasMorePages()) aria-label="Halaman berikutnya">›</button>
        </nav>
    </footer>
</div>
