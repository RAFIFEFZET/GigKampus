@extends('layouts.admin')
@section('title', 'Activity Log')

@section('content')
    <x-ui.section-header title="Activity Log"/>
    <livewire:admin.audit.index/>
@endsection
