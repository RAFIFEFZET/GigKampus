@extends('layouts.admin')

@section('title', 'Review KTM')

@section('content')
    <div class="stack">
        <x-ui.section-header title="Review KTM" subtitle="Cocokkan NIM hasil OCR dengan foto KTM sebelum memutuskan pengajuan."/>

        <livewire:admin.ktm.queue/>
    </div>
@endsection
