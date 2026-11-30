@extends('layouts.admin')
@section('title', 'Pesanan')

@section('content')
    <x-ui.section-header title="Pesanan"/>
    <livewire:admin.orders.index/>
@endsection
