<div class="stack">
    <x-ui.table-toolbar placeholder="Cari aktivitas, aktor, alasan, atau ID">
        <x-ui.select name="actorType" label="Aktor" wire:model.live="actorType" :value="$actorType"
            :options="['' => 'Semua aktor'] + $actorOptions"/>
        <x-ui.select name="entityType" label="Target" wire:model.live="entityType" :value="$entityType"
            :options="['' => 'Semua target'] + $entities"/>
        <x-ui.select name="action" label="Aktivitas" wire:model.live="action" :value="$action"
            :options="['' => 'Semua aktivitas'] + $actions"/>
        <x-ui.input name="orderId" label="ID order" type="number" min="1" wire:model.live.debounce.350ms="orderId" :value="$orderId"/>
        <x-ui.input name="dateFrom" label="Dari tanggal" type="date" wire:model.live="dateFrom" :value="$dateFrom"/>
        <x-ui.input name="dateTo" label="Sampai tanggal" type="date" wire:model.live="dateTo" :value="$dateTo"/>
    </x-ui.table-toolbar>

    <x-ui.data-table :rows="$rows">
        <x-slot:head>
            <tr>
                <th scope="col"><x-ui.sort-button field="occurred_at">Waktu (WIB)</x-ui.sort-button></th>
                <th scope="col"><x-ui.sort-button field="actor_type">Aktor</x-ui.sort-button></th>
                <th scope="col"><x-ui.sort-button field="action">Aktivitas</x-ui.sort-button></th>
                <th scope="col"><x-ui.sort-button field="entity_type">Target / Referensi</x-ui.sort-button></th>
                <th scope="col">Catatan / Alasan</th>
            </tr>
        </x-slot:head>
        @forelse ($rows as $event)
            @php($canOpenReport = $event->report && ($event->report->handled_by_admin_id === null || $admin->hasId($event->report->handled_by_admin_id)))
            <tr wire:key="admin-audit-{{ $event->id }}">
                <td>
                    <x-ui.wib-time :date="$event->occurred_at" class="tabular-nums"/>
                    <span class="block text-sm text-campus-muted">Log #{{ $event->id }}</span>
                </td>
                <td>
                    @if ($actorName = $event->actorUser?->name ?? $event->actorAdmin?->name)
                        {{ $actorName }}
                        <span class="block text-sm text-campus-muted">{{ $actorOptions[$event->actor_type->value] }}</span>
                    @else
                        {{ $actorOptions[$event->actor_type->value] }}
                    @endif
                </td>
                <td>{{ $actions[$event->action] }}</td>
                <td>
                    @unless ($event->entity_type === 'reports' && $event->report_id && $canOpenReport)
                        {{ $entities[$event->entity_type] }} #{{ $event->entity_id }}
                    @endunless
                    @if ($event->order_id && $event->entity_type !== 'orders')
                        <span class="block text-sm text-campus-muted">Order #{{ $event->order_id }}</span>
                    @endif
                    @if ($event->report_id)
                        @if ($canOpenReport)
                            <a class="block text-campus-link underline" href="{{ route('admin.reports.show', $event->report) }}">Laporan #{{ $event->report_id }}</a>
                        @elseif ($event->entity_type !== 'reports')
                            <span class="block text-sm text-campus-muted">Laporan #{{ $event->report_id }}</span>
                        @endif
                    @endif
                </td>
                <td class="max-w-80">
                    @if ($event->reason && ($event->report_id === null || $canOpenReport))
                        {{ $event->reason }}
                    @else
                        <span class="text-campus-muted">—</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5"><x-ui.empty-state title="Belum ada aktivitas yang cocok."/></td></tr>
        @endforelse
    </x-ui.data-table>
</div>
