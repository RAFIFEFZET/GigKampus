<section aria-label="Daftar Kategori">
    <x-ui.table-toolbar placeholder="Cari nama kategori">
        <label>Status kategori
            <select wire:model.live="status">
                <option value="all">Semua status</option>
                <option value="active">Aktif</option>
                <option value="inactive">Nonaktif</option>
            </select>
        </label>
    </x-ui.table-toolbar>
    <x-ui.data-table :rows="$rows">
        <x-slot:head>
            <tr>
                <th scope="col"><x-ui.sort-button field="name">Kategori</x-ui.sort-button></th>
                <th scope="col"><x-ui.sort-button field="is_active">Status</x-ui.sort-button></th>
                <th scope="col"><x-ui.sort-button field="gigs_count">Gig</x-ui.sort-button></th>
                <th scope="col"><x-ui.sort-button field="service_requests_count">Permintaan Jasa</x-ui.sort-button></th>
                <th scope="col">Aksi</th>
            </tr>
        </x-slot:head>
        @forelse ($rows as $category)
            <tr wire:key="category-{{ $category->id }}" id="kategori-{{ $category->id }}">
                <th scope="row">
                    <div class="admin-category-identity">
                        <span class="admin-category-icon"><x-domain.category-icon :$category width="20" height="20"/></span>
                        {{ $category->name }}
                    </div>
                </th>
                <td><x-domain.status-badge :status="$category->is_active ? 'active' : 'inactive'"/></td>
                <td class="tabular-nums">{{ $category->gigs_count }}</td>
                <td class="tabular-nums">{{ $category->service_requests_count }}</td>
                <td>
                    <div class="admin-category-actions">
                        <x-ui.modal :title="'Edit Kategori · '.$category->name" :open="(int) old('category_id') === $category->id && $errors->has('name')">
                            <x-slot:trigger>
                                <x-ui.button variant="secondary" class="admin-category-action">
                                    <x-domain.admin-action-icon name="edit"/> Edit<span class="sr-only"> kategori {{ $category->name }}</span>
                                </x-ui.button>
                            </x-slot:trigger>
                            <form method="POST" action="{{ route('admin.categories.rename', $category) }}" class="stack">
                                @csrf
                                @method('PATCH')
                                @include('pages.admin.category-name-field')
                                <x-ui.button type="submit">Simpan</x-ui.button>
                            </form>
                        </x-ui.modal>
                        @php($action = $category->is_active ? 'Nonaktifkan' : 'Aktifkan')
                        <x-ui.modal :title="$action.' '.$category->name.'?'">
                            <x-slot:trigger>
                                <x-ui.button variant="outline" @class(['admin-category-action', 'admin-category-deactivate' => $category->is_active, 'admin-category-activate' => ! $category->is_active])>
                                    <x-domain.admin-action-icon :name="$category->is_active ? 'block' : 'check'"/>
                                    {{ $action }}<span class="sr-only"> {{ $category->name }}</span>
                                </x-ui.button>
                            </x-slot:trigger>
                            <p>{{ $category->is_active ? 'Kategori ini akan disembunyikan dari pilihan untuk Gig dan Permintaan Jasa baru.' : 'Kategori ini akan tersedia untuk Gig dan Permintaan Jasa baru.' }}</p>
                            <form method="POST" action="{{ route('admin.categories.status', $category) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="is_active" value="{{ $category->is_active ? '0' : '1' }}">
                                <x-ui.button type="submit" :variant="$category->is_active ? 'danger' : 'primary'">{{ $action }}</x-ui.button>
                            </form>
                        </x-ui.modal>
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="5"><x-ui.empty-state title="Tidak ada kategori yang cocok" description="Coba ubah kata kunci atau filter status."/></td></tr>
        @endforelse
    </x-ui.data-table>
</section>
