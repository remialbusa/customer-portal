@extends('layouts.workspace')
@section('title',$ticket['name'])
@section('content')
@php
$status=$ticket['column_values']['status95']['text'] ?? 'Received';
$subject=$ticket['column_values']['text_mm5c1w5n']['text'] ?? $ticket['name'];
$account=$ticket['column_values']['lookup_mm4f1f6y']['display_value'] ?? null;
$branch=$ticket['column_values']['lookup_mm4fj9gp']['display_value'] ?? null;
$brand=$ticket['column_values']['text_mm5apcrc']['text'] ?? null;
$model=$ticket['column_values']['text_mm5am2kf']['text'] ?? null;
$description=$ticket['column_values']['long_text7']['text'] ?? null;
$email=$ticket['column_values']['email']['text'] ?? null;
$statusLower=strtolower((string)$status);
$stage = (str_contains($statusLower,'resolved')||str_contains($statusLower,'closed')||str_contains($statusLower,'done')||str_contains($statusLower,'complete')) ? 3
    : ((str_contains($statusLower,'progress')||str_contains($statusLower,'await')||str_contains($statusLower,'working')) ? 2 : 1);
$stageLabel = ['Reported','On site','Report filed'];
$words = preg_split('/\s+/', trim((string)$subject));
$tail = count($words) > 2 ? array_splice($words, -2) : [];
$head = implode(' ', $words);
$chipClass = $stage === 3 ? 'ws-chip--green' : ($stage === 2 ? 'ws-chip--amber' : 'ws-chip--blue');
$chipLabel = $stage === 3 ? 'Completed' : ($stage === 2 ? ($status ?: 'In progress') : 'Open');
$timeHours = intdiv((int)$timeTotal,3600);
$timeMins = intdiv((int)$timeTotal%3600,60);
@endphp

<div x-data="{{ $pollerXData }}" x-init="init()">
    <div class="ws-ticket-head">
        <a class="ws-back" href="{{ route('tsp.dashboard') }}">&larr; Back to dashboard</a>
        <span class="ws-eb">{{ $ticket['name'] }}@if($account) &middot; {{ $account }}@endif</span>
        <h1>{{ $head }}@if($tail) <em>{{ implode(' ', $tail) }}</em>@endif</h1>
        <p class="ws-mut" style="font-size:17px;">
            {{ trim(($brand ?? '').' '.($model ?? '')) ?: 'Equipment to confirm' }}
            @if($branch) &middot; {{ $branch }}@endif
            @if($email) &middot; {{ $email }}@endif
        </p>
        <p class="ws-mut ws-sm" style="margin-top:6px;">Reported request: {{ $subject }}</p>
    </div>

    <div class="ws-ticket-progress">
        <section class="ws-progress-card">
            <div class="ws-steps" style="flex:1 1 320px;">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
                    <strong>{{ $stage === 1 ? "You're on site now" : ($stage === 2 ? "Work is in progress" : 'Report filed') }}</strong>
                    <span class="ws-chip {{ $chipClass }}"><i></i>{{ $chipLabel }}</span>
                </div>
                <div class="ws-steps-track" style="margin-top:14px;" role="img" aria-label="Step {{ $stage }} of 3">
                    <i class="{{ $stage >= 1 ? 'is-done' : '' }}"></i>
                    <u class="{{ $stage >= 2 ? 'is-done' : '' }}"></u>
                    <i class="{{ $stage === 2 ? 'is-now' : ($stage > 2 ? 'is-done' : '') }}"></i>
                    <u class="{{ $stage >= 3 ? 'is-done' : '' }}"></u>
                    <i class="{{ $stage >= 3 ? 'is-done' : '' }}"></i>
                </div>
                <div class="ws-steps-labels">
                    @foreach($stageLabel as $label)<span>{{ $label }}</span>@endforeach
                </div>
            </div>
            <div class="ws-progress-action">
                <span class="ws-hand" style="font-size:22px;">All done here?</span>
                @if($existingReport)
                    @if($tsrShowUrl)
                        <a class="ws-btn ws-btn--green" :href="tsrShowUrl">View service report</a>
                    @else
                        <a class="ws-btn ws-btn--green" href="{{ route('tsp.tickets.tsr.create',$ticket['id']) }}">View service report</a>
                    @endif
                @else
                    <a class="ws-btn ws-btn--green" x-show="!hasReport" href="{{ route('tsp.tickets.tsr.create', $ticket['id']) }}" target="_blank" rel="noopener">
                        File service report <span class="ws-sr">(opens in a new tab)</span>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M13 5h6v6M19 5l-8 8M19 13v5a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1h5"/></svg>
                    </a>
                    <template x-if="hasReport && _needsReloadForLink">
                        <a class="ws-btn ws-btn--green" href="{{ route('tsp.tickets.show', $ticket['id']) }}">Refresh to view report</a>
                    </template>
                @endif
            </div>
        </section>
    </div>

    <div class="ws-ticket-layout">
        <div class="ws-ticket-main">
            <section class="ws-card ws-chat ws-chat-frame ws-ticket-chat" style="padding:0;overflow:hidden;">
                <livewire:chat-panel :ticket-id="$ticket['id']" :ticket-name="$ticket['name'] ?? null" :current-user-name="$user->name" :current-user-role="$user->role" :messages="$messages" :is-closed="false"/>
            </section>

            <section class="ws-note-card ws-ticket-notes">
                <span class="ws-hand" style="font-size:24px;">Just for the team</span>
                <p class="ws-sm" style="color:#5c4210;">Only TSP can see this. Never shown to the customer.</p>
                <div style="margin-top:12px;" class="ws-form-card">
                    <livewire:internal-notes-panel :ticket-id="$ticket['id']" :current-user-name="$user->name" :current-user-role="$user->role" :notes="$notes"/>
                </div>
            </section>

            @if($description)
                <section class="ws-card ws-card--pad ws-ticket-description">
                    <span class="ws-eb">What the customer reported</span>
                    <p style="margin-top:8px;" class="pre-line">{!! nl2br(e($description)) !!}</p>
                </section>
            @endif
        </div>

        <aside class="ws-ticket-side">
            <section class="ws-side-card ws-ticket-machine">
                    <span class="ws-eb">Affected machine</span>
                <h2 style="font-size:24px;margin:8px 0 4px;">{{ trim(($brand ?? '').' '.($model ?? '')) ?: 'Equipment to confirm' }}</h2>
                <p class="ws-sm">{{ $account ?: 'Account to confirm' }}@if($branch)<br>{{ $branch }}@endif</p>
                @if($email)<p class="ws-sm ws-mut">{{ $email }}</p>@endif
                <div class="ws-kv"><dt>Status</dt><dd><span class="ws-chip {{ $chipClass }}"><i></i>{{ $chipLabel }}</span></dd></div>
                <div class="ws-kv"><dt>Assignment</dt><dd>{{ implode(', ', $assignedNames ?? []) ?: 'Awaiting assignment' }}</dd></div>
                @if($ticket['column_values']['request_type']['text'] ?? null)
                    <div class="ws-kv"><dt>Request type</dt><dd>{{ $ticket['column_values']['request_type']['text'] }}</dd></div>
                @endif
            </section>

            <section class="ws-side-card ws-ticket-time">
                    <span class="ws-eb">Time on this ticket</span>
                <p class="ws-time-num" style="margin-top:8px;">{{ $timeHours }}h {{ $timeMins }}m</p>
                <p class="ws-mut ws-sm">{{ $timeActive ? 'Timer running.' : 'No timer running.' }}</p>
                <div style="margin-top:14px;" class="ws-form-card">
                    <livewire:time-tracker :ticket-id="$ticket['id']" :current-user-name="$user->name" :current-user-role="$user->role" :active="$timeActive" :total-seconds="$timeTotal"/>
                </div>
                @if($existingReport)
                    <p class="ws-hint" style="margin-top:12px;">Latest report: {{ $existingReport['service_status_label'] ?? 'Recorded' }}</p>
                @endif
            </section>
        </aside>
    </div>

    <div class="ws-ticket-report-bar">
        <span class="ws-hand">All done here?</span>
        @if($existingReport)
            <a class="ws-btn ws-btn--green ws-btn--sm" href="{{ $tsrShowUrl ?: route('tsp.tickets.tsr.create', $ticket['id']) }}">View service report</a>
        @else
            <a class="ws-btn ws-btn--green ws-btn--sm" x-show="!hasReport" href="{{ route('tsp.tickets.tsr.create', $ticket['id']) }}" target="_blank" rel="noopener">
                File service report <span class="ws-sr">(opens in a new tab)</span>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M13 5h6v6M19 5l-8 8M19 13v5a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1h5"/></svg>
            </a>
            <template x-if="hasReport && _needsReloadForLink">
                <a class="ws-btn ws-btn--green ws-btn--sm" href="{{ route('tsp.tickets.show', $ticket['id']) }}">Refresh to view report</a>
            </template>
        @endif
    </div>
</div>
    @once
        @push('scripts')
            <script src="{{ asset('js/portal/offline-tsr.js') }}" defer></script>
            <script>
                // Let a returning ticket tab drain queued reports after the editor closes.
                window.__tsrTicketNumber = @json((string) $ticket['id']);
                window.__tsrSyncUrl = @json(route('tsp.tickets.tsr.sync', ['id' => $ticket['id']]));
                window.__tsrStoreUrl = null;

                // ----------------------------------------------------------------
                //  ticketStatusPoller — Alpine component for the ticket-show
                //  page's status badge. Polls /tsp/tickets/{id}/status.json
                //  every 15s and, when the response shows a different
                //  status text than the page was rendered with, replaces
                //  the badge label + DaisyUI tone in place. No page
                //  reload, no Livewire round-trip — just a small fetch.
                //
                //  Also surfaces a tiny "updated Xs ago" indicator + a
                //  green pulse dot so the TSP can see at a glance that
                //  the page is still talking to the server.
                // ----------------------------------------------------------------
                window.ticketStatusPoller = function (opts) {
                    return {
                        url: opts.url,
                        intervalMs: opts.intervalMs || 15000,
                        currentStatus: opts.initialStatus || null,
                        currentBadge:  opts.initialBadge  || 'badge-ghost',
                        // Reflect reports filed in other tabs when the ticket status is refreshed.
                        hasReport: !! opts.initialHasReport,
                        tsrShowUrl: opts.tsrShowUrl || null,
                        lastFetchedAt: null,
                        lastUpdatedAt: null,
                        connected: false,
                        _timer: null,
                        // Map a status text to a Figma pill tone. The
                        // exact same match() expression lives in the
                        // controller; keep them in sync. Doing
                        // it in JS too avoids round-tripping just to
                        // recolor an existing pill.
                        _badgeFor(text) {
                            const s = (text || '').toLowerCase();
                            if (s.includes('new') || s.includes('open')) return 'bg-[#EBF2FD] text-[#3977E8]';
                            if (s.includes('progress'))                  return 'bg-[#FEF3C7] text-[#B45309]';
                            if (s.includes('awaiting'))                  return 'bg-[#FDF2F8] text-[#C1447E]';
                            if (s.includes('resolved') || s.includes('closed') || s.includes('done') || s.includes('complete')) return 'bg-[#E3F7F3] text-[#17847A]';
                            return 'bg-base-200 text-base-content/60';
                        },

                        get lastUpdatedLabel() {
                            if (! this.lastUpdatedAt) return '';
                            const sec = Math.max(0, Math.floor((Date.now() - this.lastUpdatedAt) / 1000));
                            if (sec < 5)   return 'just now';
                            if (sec < 60)  return sec + 's ago';
                            if (sec < 3600) return Math.floor(sec / 60) + 'm ago';
                            return Math.floor(sec / 3600) + 'h ago';
                        },

                        init() {
                            this.lastUpdatedAt = Date.now();
                            this._tick();
                            // Pause the poller while the tab is hidden,
                            // resume on focus — a backgrounded tab polling
                            // Monday is wasted bandwidth and may even
                            // burn API quota on long sessions.
                            document.addEventListener('visibilitychange', () => {
                                if (document.hidden) {
                                    this._stop();
                                } else {
                                    this._tick();
                                }
                            });
                        },

                        _stop() {
                            if (this._timer) {
                                clearTimeout(this._timer);
                                this._timer = null;
                            }
                        },

                        _tick() {
                            this._stop();
                            this._fetch().finally(() => {
                                // Re-arm only when the tab is still
                                // visible. If the user backgrounded
                                // the tab while the fetch was in
                                // flight, visibilitychange will
                                // re-call _tick() on return.
                                if (! document.hidden) {
                                    this._timer = setTimeout(() => this._tick(), this.intervalMs);
                                }
                            });
                        },

                        async _fetch() {
                            // Bypass HTTP cache so we always see the
                            // latest server state.
                            try {
                                const res = await fetch(this.url, {
                                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                                    credentials: 'same-origin',
                                    cache: 'no-store',
                                });
                                if (! res.ok) {
                                    this.connected = false;
                                    return;
                                }
                                const json = await res.json();
                                this.connected = true;
                                this.lastFetchedAt = Date.now();
                                this.lastUpdatedAt = Date.now();

                                const newStatus = json.status_text ?? null;
                                if (newStatus !== this.currentStatus) {
                                    this.currentStatus = newStatus;
                                    this.currentBadge  = this._badgeFor(newStatus);
                                }

                                this.hasReport = !! json.has_report;
                            } catch (e) {
                                this.connected = false;
                            }
                        },
                    };
                };
            </script>
        @endpush
    @endonce


@endsection
