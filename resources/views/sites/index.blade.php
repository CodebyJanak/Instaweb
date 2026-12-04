@extends('layouts.app')

@section('title', 'My sites')

@section('content')
<div class="flex items-end justify-between">
    <div>
        <h1 class="text-2xl font-bold tracking-tight">My sites</h1>
        <p class="mt-1 text-sm text-slate-600">Websites you've started in this browser.</p>
    </div>
    <a href="{{ route('sites.create') }}" class="btn btn-primary">New site</a>
</div>

@if ($sites->isEmpty())
    <div class="card mt-6 py-12 text-center">
        <div class="text-3xl">🌐</div>
        <p class="mt-2 font-medium">No sites yet</p>
        <p class="text-sm text-slate-500">Start with a business name, a link, or a file.</p>
    </div>
@else
    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($sites as $site)
            <a href="{{ route('sites.show', $site) }}" class="card block transition hover:border-brand-500 hover:shadow-md">
                <div class="flex items-start justify-between gap-2">
                    <h3 class="font-semibold">{{ $site->business_name }}</h3>
                    @include('partials.status-badge', ['status' => $site->status])
                </div>
                <p class="mt-1 text-sm text-slate-500">{{ $site->city ?: 'City not given' }}</p>
                <p class="mt-4 text-xs text-slate-400">Started {{ $site->created_at->diffForHumans() }}</p>
            </a>
        @endforeach
    </div>
@endif
@endsection
