@extends('layouts.admin')
@section('title', 'Laporan & Mediasi')

@section('content')
    <x-ui.section-header title="Laporan & Mediasi" subtitle="Tinjau laporan masuk, tangani kasus, dan lihat riwayat putusan."/>
    <livewire:admin.reports.queue/>
@endsection
