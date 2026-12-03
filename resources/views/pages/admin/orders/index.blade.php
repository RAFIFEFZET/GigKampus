@extends('layouts.admin')
@section('title', 'Order')

@section('content')
    <x-ui.section-header title="Order"/>
    <livewire:admin.orders.index/>
@endsection
