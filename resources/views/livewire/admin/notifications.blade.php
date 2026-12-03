<div class="stack" x-data x-on:gigkampus:inbox.window="$wire.$refresh()">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p aria-live="polite">{{ $unreadCount }} notifikasi belum dibaca</p>
        @if ($unreadCount)
            <x-ui.button variant="outline" wire:click="markAllRead" wire:loading.attr="disabled">
                Tandai semua dibaca
            </x-ui.button>
        @endif
    </div>

    <x-ui.table-toolbar placeholder="Cari judul atau isi notifikasi">
        <label>Status notifikasi
            <select wire:model.live="readStatus">
                <option value="">Semua status</option>
                <option value="unread">Belum dibaca</option>
                <option value="read">Sudah dibaca</option>
            </select>
        </label>
        <label>Jenis notifikasi
            <select wire:model.live="type">
                <option value="">Semua jenis</option>
                @foreach ($types as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </label>
    </x-ui.table-toolbar>

    <x-ui.data-table :rows="$rows">
        <x-slot:head>
            <tr>
                <th scope="col"><x-ui.sort-button field="title">Notifikasi</x-ui.sort-button></th>
                <th scope="col"><x-ui.sort-button field="type">Jenis</x-ui.sort-button></th>
                <th scope="col"><x-ui.sort-button field="read_at">Status notifikasi</x-ui.sort-button></th>
                <th scope="col"><x-ui.sort-button field="created_at">Diterima</x-ui.sort-button></th>
                <th scope="col">Tindakan</th>
            </tr>
        </x-slot:head>
        @forelse ($rows as $entry)
            <tr wire:key="notification-{{ $entry->id }}">
                <td>
                    <span class="font-semibold">{{ $entry->title }}</span>
                    <p class="mt-1 whitespace-pre-wrap wrap-break-word text-campus-muted">{{ $entry->body }}</p>
                </td>
                <td>{{ $types->get($entry->type, $entry->type) }}</td>
                <td>
                    <x-ui.badge :tone="$entry->read_at ? 'neutral' : 'info'">
                        {{ $entry->read_at ? 'Sudah dibaca' : 'Belum dibaca' }}
                    </x-ui.badge>
                </td>
                <td><x-ui.wib-time :date="$entry->created_at"/></td>
                <td>
                    <div class="flex flex-wrap gap-2">
                        @if ($destination = $entry->destinationUrl())
                            <x-ui.button variant="outline" :href="$destination">
                                Lihat detail<span class="sr-only"> {{ $entry->title }}</span>
                            </x-ui.button>
                        @endif
                        @unless ($entry->read_at)
                            <x-ui.button variant="secondary" wire:click="markRead({{ $entry->id }})" wire:loading.attr="disabled">
                                Tandai dibaca<span class="sr-only"> {{ $entry->title }}</span>
                            </x-ui.button>
                        @endunless
                    </div>
                </td>
            </tr>
        @empty
            @php($hasCriteria = $this->activeFilterCount || trim($search) !== '')
            <tr><td colspan="5">
                <x-ui.empty-state :title="$hasCriteria ? 'Tidak ada notifikasi yang sesuai' : 'Belum ada notifikasi'"
                    :description="$hasCriteria ? 'Ubah kata kunci atau filter untuk mencari notifikasi lain.' : null"/>
            </td></tr>
        @endforelse
    </x-ui.data-table>
</div>
