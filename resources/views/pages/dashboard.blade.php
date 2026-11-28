@extends('layouts.app')

@section('title', 'Bulk Search')

@section('content')
    <div
        x-data="dashboardPage({ googleAuthUrl: @js(route('google.auth')) })"
        class="w-full"
    >
        <x-dashboard.batch-input-card />
        <x-drive.results-table />
    </div>
@endsection
