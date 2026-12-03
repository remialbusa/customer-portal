@extends('layouts.workspace')
@section('title', $ticket['name'])
@section('content')

@php
    $columns = $ticket['column_values'] ?? [];
    $reference = $ticket['name'] ?: '#'.$ticket['id'];
    $subject = ($columns['text_mm5c1w5n']['text'] ?? null) ?: $reference;
    $status = ($columns['status95']['text'] ?? null) ?: 'Received';
    $lowerStatus = strtolower($status);
    $isClosed = str_contains($lowerStatus, 'resolv') || str_contains($lowerStatus, 'closed') || str_contains($lowerStatus, 'done') || str_contains($lowerStatus, 'complete');
    $isComplete = $isClosed;
    $assigned = implode(', ', $assignedNames);
    $awaitingParts = str_contains($lowerStatus, 'awaiting');
    $started = $isComplete || $assigned !== '' || $awaitingParts || str_contains($lowerStatus, 'working') || str_contains($lowerStatus, 'progress');
    $chipClass = $isComplete ? 'ws-chip--green' : ($started ? 'ws-chip--amber' : 'ws-chip--blue');
    $subtitle = $isComplete ? 'Resolved and closed.' : ($assigned ? "In progress with {$assigned}." : 'Waiting for a technician.');
    $brand = $columns['text_mm5apcrc']['text'] ?? null;
    $model = $columns['text_mm5am2kf']['text'] ?? null;
    $machine = trim(($brand ?? '').' '.($model ?? ''));
    $submitted = $columns['date']['text'] ?? null;
    $initials = collect(explode(' ', $assigned))->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->join('');
@endphp

<div class="ws-detail-head">
    <div class="ws-detail-head-row">
        <div>
            <a class="ws-back" href="{{ route('customer.requests') }}">&larr; Back to tickets</a>
            <span class="ws-eb">Service request &middot; {{ $reference }}</span>
            <h1 style="margin-top:10px;">{{ $subject }}</h1>
            <p class="ws-detail-sub">{{ $subtitle }}</p>
        </div>
    </div>
</div>

<div class="ws-wrap">            <div
                id="realtime-ticket-banner"
                x-data="customerTicketBanner({
                    ticketId: @js((string) $ticket['id']),
                    initialIsClosed: @js($isClosed),
                    initialHasTsp: @js(!empty($assignedNames)),
                })"
                x-show="visible"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 -translate-y-1"
                x-transition:enter-end="opacity-100 translate-y-0"
                x-cloak
                :class="tone === 'success' ? 'bg-success/10 border-success/40 text-success-content' : 'bg-warning/10 border-warning/40 text-warning-content'"
                class="rounded-xl border px-4 py-3 flex items-start gap-3"
                role="status"
            >
                <div :class="tone === 'success' ? 'bg-success/20 text-success' : 'bg-warning/20 text-warning'"
                     class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0">
                    <svg x-show="tone === 'success'" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    <svg x-show="tone !== 'success'" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div></div>
<div class="ws-detail-layout">
    <div class="ws-detail-main">
        <section class="ws-detail-card ws-detail-progress" aria-labelledby="progress-heading">
            <span class="ws-eb" id="progress-heading">From issue to update</span>
            <div class="ws-track" role="img" aria-label="Request progress">
                <div class="ws-track-step {{ $started ? 'is-done' : 'is-now' }}">
                    <span class="ws-track-dot">
                        @if($started) ✓ @else<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8"/><path d="M12 8v4l3 2"/></svg>@endif
                    </span>
                    <strong>Submitted</strong>
                    <time>{{ $submitted }}</time>
                </div>
                <u class="{{ $started ? 'is-done' : '' }}"></u>
                <div class="ws-track-step {{ $isComplete ? 'is-done' : ($started ? 'is-now' : 'is-pending') }}">
                    <span class="ws-track-dot">
                        @if($isComplete) ✓ @elseif($started)<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8"/><path d="M12 8v4l3 2"/></svg>@else ✓ @endif
                    </span>
                    <strong>In progress</strong>
                    <span>{{ $awaitingParts ? 'Waiting for parts' : ($assigned ?: 'Awaiting technician') }}</span>
                </div>
                <u class="{{ $isComplete ? 'is-done' : '' }}"></u>
                <div class="ws-track-step {{ $isComplete ? 'is-done' : 'is-pending' }}">
                    <span class="ws-track-dot">✓</span>
                    <strong>Resolved</strong>
                    <span>{{ $isComplete ? ('Service completed') : 'Awaiting update' }}</span>
                </div>
            </div>
        </section>

        <section class="ws-detail-card ws-detail-request" id="request-details" aria-labelledby="details-heading">
            <span class="ws-eb" id="details-heading">Request details</span>
            <dl class="ws-detail-rows">
                <div><dt>Subject</dt><dd>{{ $subject }}</dd></div>
                <div><dt>Description</dt><dd class="pre-line">{{ $columns['long_text7']['text'] ?? '' }}</dd></div>
            </dl>
        </section>

<section class="ws-detail-card ws-detail-history" aria-label="History"><span class="ws-eb">History</span><ol class="ws-history-list"><li><strong>Request recorded</strong><time>{{ $submitted }}</time></li></ol></section>
    </div>
    <aside class="ws-detail-side">
        <section class="ws-machine-card ws-detail-machine">
            <span class="ws-eb" style="color:#8fe0a8;">Affected machine</span>
            <p style="margin-top:14px;color:#b9c7dc;font-size:15px;">{{ $brand ?: 'Machine' }}</p>
            <h2>{{ $model ?: ($machine ?: 'Equipment to confirm') }}</h2>
        </section>

        <section class="ws-side-card ws-detail-summary" aria-labelledby="summary-heading">
            <span class="ws-eb" id="summary-heading">Summary</span>
            <dl class="ws-summary-rows">
                <div><dt>Status</dt><dd><span class="ws-chip {{ $chipClass }}"><i></i>{{ $status }}</span></dd></div>
                <div><dt>Type</dt><dd>{{ $columns['request_type']['text'] ?? '' }}</dd></div>
                <div><dt>Submitted</dt><dd>{{ $submitted }}</dd></div>
                <div><dt>Account</dt><dd>{{ $user?->account_name ?: 'Your laboratory' }}@if($user?->region)<span class="ws-summary-sub">{{ $customer->region }}</span>@endif</dd></div>
                <div><dt>Technician</dt><dd>
                    @if($assigned)
                        <span class="ws-tech"><span class="ws-tech-avatar">{{ $initials }}</span>{{ $assigned }}</span>
                    @else
                        Awaiting assignment
                    @endif
                </dd></div>
            </dl>
        </section>
    </aside>
</div>

    <livewire:chat-bubble
        :ticket-id="$ticket['id']"
        :ticket-name="$ticket['name'] ?? null"
        :current-user-name="$user->name"
        :current-user-role="$user->role"
        :messages="$messages"
        :is-closed="$isClosed"
    />

@endsection
