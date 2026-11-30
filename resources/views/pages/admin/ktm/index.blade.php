@extends('layouts.admin')

@section('title', 'Verifikasi KTM')

@section('content')
    <div class="stack">
        <x-ui.section-header title="Verifikasi KTM" subtitle="Tinjau pengajuan mahasiswa dan periksa kandidat NIM hasil OCR."/>

        <livewire:admin.ktm.queue/>
    </div>
@endsection
