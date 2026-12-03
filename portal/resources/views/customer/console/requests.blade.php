@extends('layouts.workspace')
@section('title','My requests')
@section('content')
@php
    $filterLabels = ['all' => 'All', 'active' => 'Active', 'completed' => 'Completed'];
@endphp

<div class="ws-ticket-head" style="padding-bottom:8px;">
    <span class="ws-eb">Service history</span>
    <h1 style="margin-top:10px;">My <em>requests.</em></h1>
    <p class="ws-mut" style="margin-top:12px;font-size:18px;">Every request you reported, with its own conversation and service updates.</p>
</div>

<div class="ws-wrap" style="padding-top:16px;padding-bottom:72px;">
    <form method="get" action="{{ route('customer.requests') }}" role="search" style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:18px;">
        <input class="ws-input" style="flex:1 1 220px;" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search subject, equipment or SR number" aria-label="Search requests">
        @if(! empty($filters['status']))
            <input type="hidden" name="status" value="{{ $filters['status'] }}">
        @endif
        <button class="ws-btn" type="submit">Search</button>
        @if(! empty($filters['q']))
            <a class="ws-btn ws-btn--plain" href="{{ route('customer.requests', array_filter(['status' => $filters['status'] ?? null])) }}">Clear</a>
        @endif
    </form>

    <div class="ws-filters" style="margin-bottom:20px;">
        @foreach($filterLabels as $value => $label)
            <a class="ws-filter {{ $activeFilter === $value ? 'is-on' : '' }}"
               href="{{ route('customer.requests', array_filter(['status' => $value === 'all' ? null : $value, 'q' => $filters['q'] ?? null])) }}">{{ $label }}</a>
        @endforeach
    </div>

    @if ($mondayUnreachable)
        <div class="ws-notice ws-notice--warn" role="status">Can't reach the ticket system right now. Please try again in a few minutes.</div>
    @elseif($tickets->isEmpty())
        <div class="ws-empty">
            <p class="ws-hand" style="font-size:24px;">No requests here.</p>
            <p class="ws-mut ws-sm" style="margin-top:6px;">
                @if(! empty($filters['q']) || ($filters['status'] ?? 'all') !== 'all')
                    No requests match this view. <a href="{{ route('customer.requests') }}" style="color:var(--green);font-weight:600;">Clear search and filters</a>.
                @else
                    <a href="{{ route('tickets.create') }}" style="color:var(--green);font-weight:600;">Report a problem</a> to start one.
                @endif
            </p>
        </div>
    @else
        <div class="ws-cards ws-cards--tickets">
            @foreach($tickets as $ticket)
                <x-customer-ticket-card :ticket="$ticket" />
            @endforeach
        </div>
    @endif
</div>
@endsection
