@props(['title', 'open' => false, 'closeLabel' => 'Batal'])

<div x-data @if ($open) x-init="$nextTick(() => $refs.dialog.showModal())" @endif>
    <span x-on:click="$refs.dialog.showModal()">{{ $trigger }}</span>
    <dialog x-ref="dialog" aria-label="{{ $title }}" {{ $attributes->class('dialog') }}>
        <div class="stack">
            <h2>{{ $title }}</h2>
            {{ $slot }}
            <form method="dialog">
                <x-ui.button variant="outline" type="submit">{{ $closeLabel }}</x-ui.button>
            </form>
        </div>
    </dialog>
</div>
