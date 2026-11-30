@extends('layouts.admin')
@section('title', 'Log Audit')

@section('content')
    <x-ui.section-header title="Log Audit"/>
    <livewire:admin.audit.index/>
@endsection
