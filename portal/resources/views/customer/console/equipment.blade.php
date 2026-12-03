@extends('layouts.workspace')
@section('title','Equipment')
@section('content')
<div class="ws-ticket-head" style="padding-bottom:8px;">
    <span class="ws-eb">Your laboratory</span>
    <h1 style="margin-top:10px;">Your <em>machines.</em></h1>
    <p class="ws-mut" style="margin-top:12px;font-size:18px;">Equipment saved to your account.</p>
</div>

<div class="ws-wrap ws-narrow" style="padding-top:16px;padding-bottom:72px;">
    @if($machines->isNotEmpty())
        <div class="ws-cards" style="grid-template-columns:repeat(auto-fill,minmax(min(280px,100%),1fr));">
            @foreach($machines as $machine)
                <article class="ws-card ws-card--pad">
                    <div class="ws-ticket-top">
                        <span class="ws-mono ws-mut">{{ $machine->is_primary ? 'PRIMARY' : 'EQUIPMENT' }}</span>
                        @if($machine->is_primary)<span class="ws-chip ws-chip--green"><i></i>Primary</span>@endif
                    </div>
                    <h2 style="font-size:22px;margin:12px 0 4px;">{{ $machine->nickname ?: trim($machine->brand.' '.$machine->model) }}</h2>
                    <p class="ws-mut ws-sm">{{ $machine->brand }} {{ $machine->model }}</p>
                    <dl style="margin-top:14px;">
                        @if($machine->serial_number)
                            <div class="ws-kv"><dt>Serial</dt><dd>{{ $machine->serial_number }}</dd></div>
                        @endif
                        @if($machine->installation_date)
                            <div class="ws-kv"><dt>Installed</dt><dd>{{ $machine->installation_date->format('M Y') }}</dd></div>
                        @endif
                    </dl>
                    <div class="ws-ticket-actions">
                        <a class="ws-btn ws-btn--plain ws-btn--sm" href="{{ route('customer.equipment.show', $machine->id) }}">History</a>
                        <a class="ws-btn ws-btn--green ws-btn--sm" href="{{ route('tickets.create', ['machine' => $machine->id]) }}">Report a problem</a>
                    </div>
                </article>
            @endforeach
        </div>
        <p class="ws-hint" style="margin-top:16px;">Manage equipment in <a href="{{ route('profile') }}" style="color:var(--green);font-weight:600;">your profile</a>.</p>
    @else
        <div class="ws-empty">
            <p class="ws-hand" style="font-size:24px;">No machines saved yet.</p>
            <p class="ws-mut ws-sm" style="margin-top:6px;">Add equipment in <a href="{{ route('profile') }}" style="color:var(--green);font-weight:600;">your profile</a> to skip typing on every request.</p>
        </div>
    @endif
</div>
@endsection
