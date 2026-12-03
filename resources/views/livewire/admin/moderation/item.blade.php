@php
    $title = match ($section) {
        'review' => 'Ulasan pesanan #'.$item->order_id,
        'account' => $item->name,
        default => $item->title,
    };
    $actions = \App\Livewire\Admin\Moderation\Index::actions($item);
@endphp
<tr wire:key="moderation-{{ $section }}-{{ $item->id }}">
    <td>#{{ $item->id }}</td>
    <td>
        <strong>{{ $title }}</strong>
        @switch($section)
            @case('gig')
                <p>{{ $item->seller->name }}</p>
                @break
            @case('request')
                <p>{{ $item->buyer->name }}</p>
                @break
            @case('review')
                <p>Penulis: {{ $item->reviewer->name }} · Penjual: {{ $item->seller->name }}</p>
                <p>{{ $item->order->category_name_snapshot }}</p>
                @break
            @case('account')
                <p>{{ $item->email }}</p>
                @break
        @endswitch
        @if ($description = $item->comment ?? $item->description)
            <details><summary class="cursor-pointer text-campus-link">{{ $section === 'review' ? 'Komentar' : 'Deskripsi' }}</summary><p class="moderation-copy">{{ $description }}</p></details>
        @endif
        @if ($latestAction)
            <details><summary class="cursor-pointer text-campus-link">Alasan tindakan terakhir</summary>
                <x-ui.wib-time :date="$latestAction->occurred_at"/><p class="moderation-copy">{{ $latestAction->reason }}</p>
            </details>
        @endif
    </td>
    <td>{{ match ($section) { 'account' => $item->is_verified ? 'Terverifikasi' : 'Belum terverifikasi', 'review' => $item->rating.'/5', default => $item->category->name } }}</td>
    <td>
        @if ($section === 'review')
            <x-ui.badge :tone="$item->is_hidden ? 'warning' : 'success'">{{ $statusOptions[$item->is_hidden ? 'hidden' : 'visible'] }}</x-ui.badge>
        @else
            <x-domain.status-badge :status="$section === 'account' ? ($item->is_suspended ? 'suspended' : 'active') : $item->status"/>
            @if ($section === 'request' && $item->is_hidden)<x-ui.badge tone="warning">{{ $statusOptions['hidden'] }}</x-ui.badge>@endif
        @endif
    </td>
    <td><x-ui.wib-time :date="$section === 'review' ? $item->review_date : $item->created_at" :with-time="false"/></td>
    <td>{{ $item->reports_count }}</td>
    <td>
        @if ($section === 'review' && ! $item->is_hidden)
            @if ($case = $item->reports->first())
                <a class="text-campus-link hover:underline" href="{{ route('admin.reports.show', $case) }}">Tinjau laporan ulasan</a>
            @else
                <span class="text-campus-muted">Tidak ada laporan ulasan yang tersedia untuk Anda.</span>
            @endif
        @elseif ($actions)
            <div class="moderation-actions">
                @foreach ($actions as $key => $label)
                    <x-ui.button variant="outline" class="admin-moderation-action" wire:click="openAction({{ $item->id }}, '{{ $key }}')" wire:loading.attr="disabled">{{ $label }}</x-ui.button>
                @endforeach
            </div>
        @else
            —
        @endif
        @if ($targetId === $item->id)
            <dialog class="dialog" wire:key="action-{{ $section }}-{{ $item->id }}-{{ $action }}" x-data x-init="$el.showModal()"
                x-on:cancel.prevent="$wire.closeAction()" aria-labelledby="moderation-action-title">
                <form wire:submit="apply" class="stack">
                    <h2 id="moderation-action-title">{{ $actions[$action] ?? 'Tindakan moderasi' }}</h2>
                    <p>{{ $title }}</p>
                    @error('action')<x-ui.alert tone="warning">{{ $message }}</x-ui.alert>@enderror
                    <x-ui.textarea name="reason" label="Alasan tindakan" wire:model="reason" maxlength="1000" required/>
                    <div class="moderation-actions">
                        <x-ui.button type="submit" wire:loading.attr="disabled">Simpan Tindakan</x-ui.button>
                        <x-ui.button variant="outline" wire:click="closeAction">Batal</x-ui.button>
                    </div>
                </form>
            </dialog>
        @endif
    </td>
</tr>
