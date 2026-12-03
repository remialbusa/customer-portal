@extends('layouts.workspace')
@section('title', 'Equipment details')
@section('content')
<div class="ws-ticket-head ws-page-column">
    <a class="ws-back" href="{{ route('customer.equipment') }}">&larr; Back to your equipment</a>
    <span class="ws-eb">Your laboratory</span>
    <h1>{{ $machine->nickname ?: $machine->display_label }}</h1>
    <p class="ws-mut">{{ $machine->brand }} {{ $machine->model }}</p>
    <a class="ws-btn ws-btn--green" href="{{ route('tickets.create', ['machine' => $machine->id]) }}">Report a problem &rarr;</a>
</div>
<div class="ws-wrap ws-page-column">
    <h2>Service history</h2>
    <p class="ws-mut">Your requests for this make and model.</p>
    @if($mondayUnreachable)
        <p class="ws-notice ws-notice--warn" role="status">Can't reach the ticket system right now.</p>
    @elseif($tickets->isEmpty())
        <p class="ws-empty">No requests here yet.</p>
    @else
        <div class="ws-cards ws-cards--tickets">
            @foreach($tickets as $ticket)
                <x-customer-ticket-card :ticket="$ticket" />
            @endforeach
        </div>
    @endif
</div>
@endsection
