<div class="stack">
    <x-ui.table-toolbar placeholder="Cari tindakan, alasan, entitas, pelaku, atau ID">
        <x-ui.select name="actorType" label="Pelaku" wire:model.live="actorType" :value="$actorType"
            :options="['' => 'Semua pelaku'] + $actorOptions"/>
        <x-ui.select name="entityType" label="Entitas" wire:model.live="entityType" :value="$entityType"
            :options="['' => 'Semua entitas'] + $entities"/>
        <x-ui.select name="action" label="Tindakan" wire:model.live="action" :value="$action"
            :options="['' => 'Semua tindakan'] + $actions"/>
        <x-ui.input name="orderId" label="ID pesanan" type="number" min="1" wire:model.live.debounce.350ms="orderId" :value="$orderId"/>
        <x-ui.input name="dateFrom" label="Sejak (WIB)" type="date" wire:model.live="dateFrom" :value="$dateFrom"/>
        <x-ui.input name="dateTo" label="Sampai (WIB)" type="date" wire:model.live="dateTo" :value="$dateTo"/>
    </x-ui.table-toolbar>

    <x-ui.data-table :rows="$rows">
        <x-slot:head>
            <tr>
                <th scope="col"><x-ui.sort-button field="occurred_at">Waktu</x-ui.sort-button></th>
                <th scope="col"><x-ui.sort-button field="actor_type">Pelaku</x-ui.sort-button></th>
                <th scope="col"><x-ui.sort-button field="action">Tindakan</x-ui.sort-button></th>
                <th scope="col"><x-ui.sort-button field="entity_type">Entitas</x-ui.sort-button></th>
                <th scope="col">Perubahan</th>
            </tr>
        </x-slot:head>
        @forelse ($rows as $event)
            <tr wire:key="admin-audit-{{ $event->id }}">
                <td>
                    <x-ui.wib-time :date="$event->occurred_at" class="tabular-nums"/>
                    <span class="block text-sm text-campus-muted">Log #{{ $event->id }}</span>
                </td>
                <td>
                    {{ $actorOptions[$event->actor_type->value] }}
                    <span class="block">{{ $event->actorUser?->name ?? $event->actorAdmin?->name }}</span>
                </td>
                <td class="break-words">
                    {{ $event->action }}
                    @if ($event->reason && (! $event->report?->handled_by_admin_id || $admin->hasId($event->report->handled_by_admin_id)))
                        <p class="text-sm text-campus-muted">{{ $event->reason }}</p>
                    @endif
                </td>
                <td>
                    {{ $event->entity_type }} #{{ $event->entity_id }}
                    @if ($event->order_id)
                        <span class="block text-sm text-campus-muted">Pesanan #{{ $event->order_id }}</span>
                    @endif
                    @if ($event->report_id)
                        @if ($event->report && ($event->report->handled_by_admin_id === null || $admin->hasId($event->report->handled_by_admin_id)))
                            <a class="block text-campus-link underline" href="{{ route('admin.reports.show', $event->report) }}">Laporan #{{ $event->report_id }}</a>
                        @else
                            <span class="block text-sm text-campus-muted">Laporan #{{ $event->report_id }}</span>
                        @endif
                    @endif
                </td>
                <td>
                    <x-ui.modal :title="'Diff JSON · Log #'.$event->id" close-label="Tutup" class="admin-audit-dialog">
                        <x-slot:trigger>
                            <x-ui.button variant="outline">Lihat Diff JSON<span class="sr-only"> log #{{ $event->id }}</span></x-ui.button>
                        </x-slot:trigger>
                        <p class="text-sm text-campus-muted">Menampilkan kolom yang berubah dan dapat ditinjau.</p>
                        <dl class="admin-audit-diff">
                            @foreach ($changes[$event->id] as $label => $json)
                                <div>
                                    <dt class="font-semibold">{{ $label }}</dt>
                                    <dd><pre>{{ $json }}</pre></dd>
                                </div>
                            @endforeach
                        </dl>
                    </x-ui.modal>
                </td>
            </tr>
        @empty
            <tr><td colspan="5"><x-ui.empty-state title="Tidak ada log audit yang cocok."/></td></tr>
        @endforelse
    </x-ui.data-table>
</div>
