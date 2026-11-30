@extends('layouts.admin')

@section('title', 'Kategori')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <x-ui.section-header title="Kategori" subtitle="Kelola kategori yang tersedia untuk Gig dan Permintaan Jasa."/>
        <x-ui.modal title="Tambah Kategori" :open="old('category_id') === null && $errors->has('name')">
            <x-slot:trigger><x-ui.button>Tambah Kategori</x-ui.button></x-slot:trigger>
            <form method="POST" action="{{ route('admin.categories.store') }}" class="stack">
                @csrf
                @include('pages.admin.category-name-field', ['category' => null])
                <x-ui.button type="submit">Tambah Kategori</x-ui.button>
            </form>
        </x-ui.modal>
    </div>
    <livewire:admin.categories.index/>
@endsection
