@extends('layouts.workspace')
@section('title','Service overview')
@section('content')
@php
    $greeting = now()->hour < 12 ? 'Good morning' : (now()->hour < 18 ? 'Good afternoon' : 'Good evening');
    $firstName = explode(' ', trim((string) $user->name))[0] ?? '';
    $cards = $tickets;
@endphp

<section class="ws-hero">
    <div class="ws-hero-copy">
        <span class="ws-eb">{{ $user->account_name ?? 'Your laboratory' }}@if($user->branch) &middot; {{ $user->branch }}@endif</span>
        <h1 class="ws-greeting">{{ $greeting }}, <em>{{ $firstName }}.</em></h1>
        @unless ($mondayUnreachable)
        <p class="ws-hero-sub">
            Here's where things stand:
            <strong>{{ $stats['open'] }}</strong> waiting for us,
            <strong>{{ $stats['in_progress'] + $stats['awaiting'] }}</strong> being fixed
            and <strong>{{ $stats['resolved'] }}</strong> done.
        </p>
        @endunless
    </div>
    <div class="ws-cta-side ws-cta-side--customer">
        <span class="ws-hand">Need support?</span>
        <a class="ws-btn ws-btn--green" href="{{ route('tickets.create') }}" style="min-height:56px;font-size:17px;padding:0 28px">
            New request &rarr;
        </a>
    </div>
</section>

@if(session('status'))
    <div class="ws-wrap"><div class="ws-notice" role="status">{{ session('status') }}</div></div>
@endif
@if ($mondayUnreachable)
    <div class="ws-wrap"><div class="ws-notice ws-notice--warn" role="status">Can't reach the ticket system right now. Please try again in a few minutes.</div></div>
@endif

<section class="ws-band" aria-labelledby="requests-heading">
    <div class="ws-wrap">
        <div class="ws-section-head">
            <h2 id="requests-heading">My requests</h2>
            <div class="ws-filters" role="group" aria-label="Filter requests">
                <a class="ws-filter is-on" href="{{ route('customer.requests') }}">All {{ $stats['open'] + $stats['in_progress'] + $stats['awaiting'] + $stats['resolved'] }}</a>
                <a class="ws-filter" href="{{ route('customer.requests', ['status' => 'active']) }}">Active {{ $stats['open'] + $stats['in_progress'] + $stats['awaiting'] }}</a>
                <a class="ws-filter" href="{{ route('customer.requests', ['status' => 'completed']) }}">Done {{ $stats['resolved'] }}</a>
            </div>
        </div>

        @if($cards->isEmpty())
            <div class="ws-empty">
                <p class="ws-hand" style="font-size:24px;">Nothing here yet.</p>
                <p class="ws-mut ws-sm" style="margin-top:6px;">Report a problem and it will appear here.</p>
            </div>
        @else
            <div class="ws-cards ws-cards--tickets">
                @foreach($cards as $ticket)
                    <x-customer-ticket-card :ticket="$ticket" />
                @endforeach
            </div>
        @endif

        <div class="ws-panel">
            <div>
                <span class="ws-hand">You're not on your own</span>
                <p>We usually reply within a few hours on business days. Questions about statuses or your account? The help center has quick answers.</p>
            </div>
            <a class="ws-btn ws-btn--white" href="{{ route('help') }}">Open help center</a>
        </div>

        @if($machines->isNotEmpty())
            <div class="ws-section-head" style="margin-top:32px;">
                <h2>Equipment at your site</h2>
                <a class="ws-mono" href="{{ route('customer.equipment') }}" style="color:var(--green);text-decoration:none;">View all &rarr;</a>
            </div>
            <div class="ws-list">
                @foreach($machines as $machine)
                    <a class="ws-row" href="{{ route('customer.equipment.show', $machine->id) }}">
                        <span class="ws-row-main">
                            <span class="ws-row-title">{{ $machine->nickname ?: trim($machine->brand.' '.$machine->model) }}</span>
                            <span class="ws-row-meta">{{ trim($machine->brand.' '.$machine->model) !== '' ? trim($machine->brand.' '.$machine->model) : 'Equipment record' }}@if($machine->serial_number) &middot; {{ $machine->serial_number }}@endif</span>
                        </span>
                        <span class="ws-mono ws-mut">{{ $machine->is_primary ? 'PRIMARY' : 'VIEW' }}</span>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</section>
@endsection
