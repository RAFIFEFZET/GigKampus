<div class="stack">
    <x-ui.section-header title="Moderasi" subtitle="Tinjau Gig, permintaan jasa, ulasan, dan akun mahasiswa."/>
    <nav class="admin-moderation-tabs" aria-label="Jenis moderasi">
        @foreach (\App\Livewire\Admin\Moderation\Index::SECTIONS as $key => $label)
            <button type="button" class="admin-moderation-pill" aria-pressed="{{ $section === $key ? 'true' : 'false' }}"
                wire:click="$set('section', '{{ $key }}')">
                {{ $label }} <span class="admin-moderation-count">{{ $counts[$key] }}</span>
            </button>
        @endforeach
    </nav>
    <div wire:key="moderation-table-{{ $section }}">
        <x-ui.table-toolbar :placeholder="match ($section) {
            'gig' => 'Cari judul, penjual, atau ID',
            'request' => 'Cari judul, pembeli, atau ID',
            'review' => 'Cari komentar, nama, atau ID',
            'account' => 'Cari nama, NIM, email, atau ID',
        }">
            <label>Status
                <select wire:model.live="status">
                    @foreach ($statusOptions as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                </select>
            </label>
            @if (in_array($section, ['gig', 'request'], true))
                <label>Kategori
                    <select wire:model.live="category">
                        <option value="">Semua kategori</option>
                        @foreach ($categories as $option)<option value="{{ $option->id }}">{{ $option->name }}</option>@endforeach
                    </select>
                </label>
            @elseif ($section === 'review')
                <label>Nilai ulasan
                    <select wire:model.live="rating">
                        <option value="">Semua nilai</option>
                        @foreach (range(5, 1) as $value)<option value="{{ $value }}">{{ $value }}/5</option>@endforeach
                    </select>
                </label>
            @else
                <label>Verifikasi KTM
                    <select wire:model.live="verification">
                        <option value="">Semua akun</option><option value="verified">Terverifikasi</option><option value="unverified">Belum terverifikasi</option>
                    </select>
                </label>
            @endif
        </x-ui.table-toolbar>
        @if ($saved)<x-ui.alert tone="success">Tindakan moderasi berhasil disimpan.</x-ui.alert>@endif
        @if ($targetId === null)
            @error('action')<x-ui.alert tone="warning">{{ $message }}</x-ui.alert>@enderror
        @endif
        <x-ui.data-table :rows="$items">
            <x-slot:head>
                <tr>
                    <th scope="col"><x-ui.sort-button field="id">ID</x-ui.sort-button></th>
                    @if ($section === 'review')
                        <th scope="col">Ulasan</th>
                        <th scope="col"><x-ui.sort-button field="rating">Nilai ulasan</x-ui.sort-button></th>
                    @elseif ($section === 'account')
                        <th scope="col"><x-ui.sort-button field="name">Mahasiswa</x-ui.sort-button></th>
                        <th scope="col"><x-ui.sort-button field="is_verified">Verifikasi KTM</x-ui.sort-button></th>
                    @else
                        <th scope="col"><x-ui.sort-button field="title">{{ $section === 'gig' ? 'Gig' : 'Permintaan Jasa' }}</x-ui.sort-button></th>
                        <th scope="col">Kategori</th>
                    @endif
                    <th scope="col"><x-ui.sort-button :field="match ($section) { 'account' => 'is_suspended', 'review' => 'is_hidden', default => 'status' }">Status</x-ui.sort-button></th>
                    <th scope="col"><x-ui.sort-button :field="$section === 'review' ? 'review_date' : 'created_at'">{{ $section === 'account' ? 'Terdaftar' : 'Dibuat' }}</x-ui.sort-button></th>
                    <th scope="col"><x-ui.sort-button field="reports_count">Laporan terkait</x-ui.sort-button></th>
                    <th scope="col">Tindakan</th>
                </tr>
            </x-slot:head>
            @forelse ($items as $item)
                @include('livewire.admin.moderation.item', ['latestAction' => $reasons->get($item->id)])
            @empty
                @php($hasCriteria = $this->activeFilterCount || trim($search) !== '')
                <tr><td colspan="7">
                    <x-ui.empty-state :title="$hasCriteria ? 'Tidak ada hasil yang sesuai' : 'Belum ada data untuk ditinjau'"
                        :description="$hasCriteria ? 'Ubah kata kunci atau filter untuk mencari hasil lain.' : null"/>
                </td></tr>
            @endforelse
        </x-ui.data-table>
    </div>
</div>
