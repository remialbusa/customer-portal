{{-- Technician queue — reference "Friendly" design. Wire actions and polling preserved. --}}
<div wire:poll.20s.keep-alive="pollRefresh"
     x-data="{ toasts: [] }"
     @toast.window="toasts.push({ id: Date.now()+Math.random(), type: $event.detail.type, title: $event.detail.title, body: $event.detail.body }); setTimeout(()=>toasts.shift(),4000)">
    @php
        $field = function (array $t, string $col): ?string {
            $c = $t['item']['column_values'][$col] ?? [];
            return $c['display_value'] ?? $c['text'] ?? $c['value'] ?? null;
        };
        $stageOf = function (?string $status): int {
            $s = strtolower((string) $status);
            if (str_contains($s, 'resolved') || str_contains($s, 'closed') || str_contains($s, 'done') || str_contains($s, 'complete')) return 3;
            if (str_contains($s, 'progress') || str_contains($s, 'await') || str_contains($s, 'working')) return 2;
            return 1;
        };
        $chipOf = function (?string $status): array {
            $s = strtolower((string) $status);
            if (str_contains($s, 'resolved') || str_contains($s, 'closed') || str_contains($s, 'done') || str_contains($s, 'complete')) return ['Completed', 'ws-chip--green'];
            if (str_contains($s, 'progress') || str_contains($s, 'working')) return ['In progress', 'ws-chip--amber'];
            if (str_contains($s, 'await')) return ['Waiting for parts', 'ws-chip--amber'];
            return [$status ?: 'Open', 'ws-chip--blue'];
        };
        $roleLabel = match(auth()->user()->role) {
            'fse' => 'Field service engineer',
            'its' => 'IT specialist',
            'manager' => 'Manager',
            'admin' => 'Administrator',
            default => ucfirst((string) auth()->user()->role),
        };
        $firstName = explode(' ', trim((string) auth()->user()->name))[0] ?? '';
        $greeting = now()->hour < 12 ? 'Good morning' : (now()->hour < 18 ? 'Good afternoon' : 'Good evening');
        $mine = $this->filteredMyTickets;
        $pendingTransfersByTicket = collect($myPendingTransfers)->keyBy('monday_ticket_id');
        $available = $this->filteredAvailable;
        $openMine = collect($mine)->first(fn ($t) => $stageOf($t['status_text'] ?? null) === 1);
        $activeMine = collect($mine)->first(fn ($t) => $stageOf($t['status_text'] ?? null) < 3);
        $next = $openMine ?? $activeMine ?? ($available[0] ?? null);
        $nextIsMine = $next !== null && collect($mine)->contains(fn ($t) => (string) $t['id'] === (string) $next['id']);
        $syncedCount = \App\Models\ServiceReport::where('user_id', auth()->id())
            ->where('sync_state', \App\Enums\SyncState::Synced->value)
            ->count();
        $openCount = (int) $stats['open'];
        $progressCount = (int) $stats['in_progress'];
        $activeCount = (int) $stats['total'] - (int) $stats['resolved'];
        $stageLabels = ['Reported', 'On site', 'Report filed'];
        $allOn = empty($filters['status']);
        $openOn = in_array('open', $filters['status'] ?? [], true);
        $progressOn = in_array('in_progress', $filters['status'] ?? [], true);
    @endphp

    <div class="ws-sr" aria-live="polite">
        <template x-for="t in toasts" :key="t.id"><p x-text="t.title + '. ' + t.body"></p></template>
    </div>
    <div style="position:fixed;top:16px;right:16px;z-index:130;display:grid;gap:8px;max-width:340px;">
        <template x-for="t in toasts" :key="t.id">
            <div class="ws-notice" :class="t.type === 'error' ? 'ws-notice--warn' : ''" style="margin:0;background:var(--card);">
                <strong x-text="t.title"></strong>
                <span class="ws-sm ws-mut" x-text="t.body" style="display:block;margin-top:2px;"></span>
            </div>
        </template>
    </div>

    <section class="ws-hero">
        <div class="ws-hero-copy">
            <span class="ws-eb">{{ strtoupper($roleLabel) }}@if(auth()->user()->region) &middot; {{ auth()->user()->region }}@endif</span>
            <h1>{{ $greeting }}, <em>{{ $firstName }}.</em></h1>
            <p class="ws-hero-sub">
                @if($activeCount > 0)
                    You have {{ $activeCount }} active ticket{{ $activeCount === 1 ? '' : 's' }}:
                    <strong>{{ $openCount }}</strong> waiting for you to start
                    and <strong>{{ $progressCount }}</strong> in progress.
                @elseif(count($available) > 0)
                    <strong>{{ count($available) }}</strong> ticket{{ count($available) === 1 ? '' : 's' }} are available in your region.
                    Claim one to start working.
                @else
                    Your queue is clear. New tickets in your region will appear here.
                @endif
            </p>
        </div>
        @if($next)
            <div class="ws-cta-side">
                <span class="ws-hand">Up next</span>
                <svg width="44" height="58" viewBox="0 0 44 58" fill="none" stroke="#2a6a3a" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 3C38 12 6 30 22 49"/><path d="M12 41l10 10 10-11"/>
                </svg>
                @if($nextIsMine)
                    <a class="ws-btn ws-btn--green" href="{{ route('tsp.tickets.show', $next['id']) }}" style="min-height:56px;font-size:17px;padding:0 28px;">Open {{ $next['name'] }} &rarr;</a>
                @else
                    <button type="button" wire:click="showClaimModal('{{ $next['id'] }}')" class="ws-btn ws-btn--green" style="min-height:56px;font-size:17px;padding:0 28px;">Claim {{ $next['name'] }} &rarr;</button>
                @endif
            </div>
        @endif
    </section>

    @if($flashStatus)
        <div class="ws-wrap"><div class="ws-notice" role="status">{{ $flashStatus }}</div></div>
    @endif
    @if($regionWarning)
        <div class="ws-wrap"><div class="ws-notice ws-notice--warn">{{ $regionWarning }}</div></div>
    @endif
    @if(empty(auth()->user()->monday_id))
        <div class="ws-wrap"><div class="ws-notice ws-notice--warn">Your account is not linked to Monday yet. Tickets will not appear until an administrator sets your Monday ID.</div></div>
    @endif

    <section class="ws-band" aria-labelledby="my-tickets-heading">
        <div class="ws-wrap">
            @if(!empty($available))
                <section class="pool" aria-labelledby="available-heading">
                    <div class="ws-regional-head">
                        <div>
                            <span class="ws-eb">Regional pool</span>
                            <h2 id="available-heading">Available tickets</h2>
                            <span class="ws-hand">Up for grabs!</span>
                        </div>
                        <span class="chip ok" style="font-size:14px;flex:none"><i></i>{{ count($available) }} waiting</span>
                    </div>
                    @foreach($available as $t)
                        <article class="tixh" wire:key="available-{{ $t['id'] }}">
                            <div class="id">
                                <span>{{ $t['name'] }}</span>
                                <small>Regional pool</small>
                            </div>
                            <div class="bd">
                                <h3 style="font-size:20px">{{ $t['subject_text'] ?: $t['name'] }}</h3>
                                <div class="mut sm" style="margin-top:4px">{{ $t['account_name'] ?: 'Account to confirm' }} &middot; {{ trim(($field($t, 'text_mm5apcrc') ?? '').' '.($field($t, 'text_mm5am2kf') ?? '')) ?: 'Equipment to confirm' }}</div>
                            </div>
                            <div class="ac">
                                <button type="button" class="btn g r" data-claim-open="{{ $t['id'] }}" wire:click="showClaimModal('{{ $t['id'] }}')" wire:loading.attr="disabled" style="min-width:120px">Claim</button>
                            </div>
                        </article>
                    @endforeach
                </section>
            @endif

            <div class="ws-section-head">
                <h2 id="my-tickets-heading">My tickets</h2>
                <div class="ws-filters" role="group" aria-label="Filter tickets">
                    <button type="button" class="ws-filter {{ $allOn ? 'is-on' : '' }}" wire:click="resetFilters">All {{ $activeCount }}</button>
                    <button type="button" class="ws-filter {{ $openOn ? 'is-on' : '' }}" wire:click="toggleStatusFilter('open')">Open {{ $openCount }}</button>
                    <button type="button" class="ws-filter {{ $progressOn ? 'is-on' : '' }}" wire:click="toggleStatusFilter('in_progress')">In progress {{ $progressCount }}</button>
                </div>
            </div>

            <div class="ws-actions mb-4">
                <a class="ws-btn ws-btn--plain" href="{{ route('tsp.reports') }}#completed-tickets">Completed tickets</a>
            </div>

            @if(!empty($incomingTransfers))
                <div class="ws-card ws-card--pad" style="margin-bottom:20px;">
                    <span class="ws-eb">Transfer requests</span>
                    <h3 style="font-size:20px;margin:6px 0 10px;">Confirm to take over the assignment</h3>
                    <div class="ws-list">
                        @foreach($incomingTransfers as $tr)
                            <div class="ws-row" wire:key="transfer-{{ $tr['id'] }}">
                                <span class="ws-row-main">
                                    <span class="ws-row-title">#{{ $tr['monday_ticket_id'] }} &middot; {{ $tr['ticket_label'] }}</span>
                                    <span class="ws-row-meta">From {{ $tr['from_name'] }} &middot; {{ $tr['created_at'] }}</span>
                                </span>
                                <span style="display:flex;gap:8px;flex-wrap:wrap;">
                                    <button type="button" class="ws-btn ws-btn--sm" wire:click="acceptTransfer({{ $tr['id'] }})" wire:confirm="Accept transfer of ticket #{{ $tr['monday_ticket_id'] }}? It will be reassigned to you on Monday.com.">Accept</button>
                                    <button type="button" class="ws-btn ws-btn--plain ws-btn--sm" wire:click="declineTransfer({{ $tr['id'] }})" wire:confirm="Decline this transfer request? The ticket stays with the current TSP.">Decline</button>
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if(empty($mine))
                <div class="ws-empty">
                    <p class="ws-hand" style="font-size:24px;">No tickets claimed yet.</p>
                    <p class="ws-mut ws-sm" style="margin-top:6px;">Pick one up from the available pool below, or wait for new tickets in your region.</p>
                </div>
            @else
                <div class="ws-tsp-ticket-grid">
                    @foreach($mine as $t)
                        @php
                            $stage = $stageOf($t['status_text'] ?? null);
                            [$chipLabel, $chipClass] = $chipOf($t['status_text'] ?? null);
                            $equipment = trim(($field($t, 'text_mm5apcrc') ?? '').' '.($field($t, 'text_mm5am2kf') ?? ''));
                            $account = $field($t, 'lookup_mm4f1f6y') ?? $t['account_name'] ?? null;
                            $priority = $t['priority_text'] ?? null;
                            if (! $priority) {
                                $requestTypeText = $t['request_type_text'] ?? null;
                                $priority = $requestTypeText === 'Repair (Urgent)'
                                    ? 'Urgent'
                                    : ($requestTypeText === 'Request (Non-urgent)' ? 'Normal' : null);
                            }
                            $reported = $t['created_at'] ?? $t['item']['created_at'] ?? null;
                            $updated = $t['updated_at'] ?? null;
                            $headColor = $stage === 3 ? '#1f6a35' : ($stage === 1 ? '#1d4f8f' : '#0b2240');
                            $refChip = match ($chipClass) {
                                'ws-chip--green' => 'ok',
                                'ws-chip--amber' => 'am',
                                'ws-chip--blue' => 'bl',
                                default => '',
                            };
                        @endphp
                        <article class="tix" style="--b:{{ $headColor }}" wire:key="mine-{{ $t['id'] }}">
                            <div class="tx-h">
                                <span>{{ $t['name'] }}</span>
                                <span>Service ticket</span>
                            </div>
                            <div class="tx-b">
                                <span class="chip {{ $refChip }}"><i></i>{{ $chipLabel }}</span>
                                <h3><a href="{{ route('tsp.tickets.show', $t['id']) }}">{{ $t['subject_text'] ?: $t['name'] }}</a></h3>
                                <div class="mut sm">{{ $equipment !== '' ? $equipment : 'Equipment to confirm' }}</div>
                                <div class="tx-f">
                                    <div><span class="l">Reported</span><b>{{ $reported ? \Illuminate\Support\Carbon::parse($reported)->format('M j') : '—' }}</b></div>
                                    <div><span class="l">Customer</span><b>{{ $account ?: 'Account to confirm' }}</b></div>
                                    <div><span class="l">Priority</span><b>{{ $priority ?: '—' }}</b></div>
                                </div>
                                <div class="jr" role="img" aria-label="Step {{ $stage }} of 3">
                                    <i class="{{ $stage === 1 ? 'n' : 'd' }}"></i>
                                    <u class="{{ $stage >= 2 ? 'd' : '' }}"></u>
                                    <i class="{{ $stage === 2 ? 'n' : ($stage > 2 ? 'd' : '') }}"></i>
                                    <u class="{{ $stage >= 3 ? 'd' : '' }}"></u>
                                    <i class="{{ $stage >= 3 ? 'd' : '' }}"></i>
                                </div>
                                <div class="jl">
                                    @foreach($stageLabels as $label)<span>{{ $label }}</span>@endforeach
                                </div>
                            </div>
                            <div class="tx-p"></div>
                            <div class="tx-s">
                                <p>{{ $t['status_text'] ?: 'Awaiting a status from Monday' }}@if($updated) &middot; updated {{ \Illuminate\Support\Carbon::parse($updated)->diffForHumans() }}@endif</p>
                                <div class="tx-bc">
                                    <div>
                                        <svg width="63" height="34" viewBox="0 0 63 34" fill="#0b2240" aria-hidden="true">
                                            <rect x="0" y="0" width="3" height="34"></rect><rect x="9" y="0" width="1" height="34"></rect>
                                            <rect x="15" y="0" width="1" height="34"></rect><rect x="21" y="0" width="3" height="34"></rect>
                                            <rect x="30" y="0" width="1" height="34"></rect><rect x="36" y="0" width="1" height="34"></rect>
                                            <rect x="42" y="0" width="3" height="34"></rect><rect x="51" y="0" width="1" height="34"></rect>
                                            <rect x="57" y="0" width="1" height="34"></rect>
                                        </svg>
                                        <small>{{ str_pad((string) $t['id'], 5, '0', STR_PAD_LEFT) }}</small>
                                    </div>
                                </div>
                                <div style="display:flex;gap:10px;margin-top:14px">
                                    <a class="btn r" href="{{ route('tsp.tickets.show', $t['id']) }}" style="flex:1">Open ticket</a>
                                    @if($pendingTransfer = $pendingTransfersByTicket->get($t['id']))
                                        <button type="button" class="btn o r" wire:click="cancelPendingTransfer({{ $pendingTransfer['id'] }})" wire:confirm="Cancel this pending transfer?">Cancel transfer</button>
                                    @else
                                    <button type="button" class="btn o r" wire:click="openTransfer('{{ $t['id'] }}')">Transfer</button>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif

            @if((int) $stats['error_count'] > 0)
                <div class="ws-panel ws-panel--alert" style="margin-top:24px;align-items:flex-start;">
                    <div>
                        <strong>{{ (int) $stats['error_count'] }} service report{{ (int) $stats['error_count'] === 1 ? '' : 's' }} need attention.</strong>
                        <p>{{ $errorReports[0]['error'] ?? 'A queued report could not reach Monday.' }}</p>
                        @foreach($errorReports as $report)
                            <div class="ws-actions" wire:key="report-error-{{ $report['id'] }}">
                                <span>TSR #{{ $report['id'] }}</span>
                                <button type="button" class="ws-btn ws-btn--plain ws-btn--sm" wire:click="retrySync({{ $report['id'] }})">Retry</button>
                                <button type="button" class="ws-btn ws-btn--plain ws-btn--sm" wire:click="discardReport({{ $report['id'] }})" wire:confirm="Discard this report from the sync queue?">Discard</button>
                            </div>
                        @endforeach
                    </div>
                    <button type="button" class="ws-btn ws-btn--sm" wire:click="retryAll">Retry sync</button>
                </div>
            @elseif((int) $stats['pending_count'] > 0)
                <div class="ws-panel ws-panel--sync" style="margin-top:24px;">
                    <div class="ws-sync-check">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                        <div>
                            <strong>{{ (int) $stats['pending_count'] }} report{{ (int) $stats['pending_count'] === 1 ? ' is' : 's are' }} queued.</strong>
                            <p>Saved on this device. Syncing resumes automatically.</p>
                        </div>
                    </div>
                    <button type="button" class="ws-btn ws-btn--plain ws-btn--sm" wire:click="retryAll">Sync now</button>
                </div>
            @else
                <div class="ws-panel ws-panel--sync" style="margin-top:24px;">
                    <div class="ws-sync-check">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 13l4 4L19 7"/></svg>
                        <div>
                            <strong>{{ $syncedCount > 0 ? 'All synced' : 'Sync queue clear' }}</strong>
                            <p>{{ $syncedCount > 0 ? 'Every service report is synced.' : 'No service reports are waiting to sync.' }}</p>
                        </div>
                    </div>
                </div>
            @endif

            @include('livewire.tsp.production-queue-controls')

            <div style="margin-top:18px;display:flex;justify-content:flex-end;">
                <button type="button" class="ws-btn ws-btn--plain ws-btn--sm" wire:click="refresh" wire:loading.attr="disabled">Refresh queue</button>
            </div>
        </div>
    </section>

    @if($claimingTicket)
        @php
            $claimMachine = trim(($field($claimingTicket, 'text_mm5apcrc') ?? '').' '.($field($claimingTicket, 'text_mm5am2kf') ?? ''));
            $claimDescription = $field($claimingTicket, 'long_text7');
        @endphp
        <dialog id="claim-dialog" class="ws-claim-dialog" data-ticket-id="{{ $claimingTicket['id'] }}" aria-labelledby="claim-title"
                x-data
                x-init="if (!$el.open) { $el._opener = document.activeElement; $el.showModal(); } $el.addEventListener('close', async () => { const opener = $el._opener; const id = $el.dataset.ticketId; await $wire.cancelClaim(); requestAnimationFrame(() => { const original = (opener && opener.matches && opener.matches('[data-claim-open]')) ? opener : null; const current = Array.from(document.querySelectorAll('[data-claim-open]')).find(node => node.dataset.claimOpen === id); const target = original || current; if (target) target.focus(); }); });"
                @click="if ($event.target === $el) $el.close()">
            <div class="ws-claim-card">
                <header class="ws-claim-head">
                    <span>Claim ticket</span>
                    <button type="button" class="ws-claim-close" @click="$el.closest('dialog').close()" aria-label="Close claim dialog">&times;</button>
                </header>
                <div class="ws-claim-body">
                    <h2 id="claim-title">Claim this ticket?</h2>
                    <p class="ws-mut">Have a quick look before you take it on.</p>
                    <dl class="ws-claim-rows">
                        <div><dt>Ticket</dt><dd>{{ $claimingTicket['name'] }}</dd></div>
                        <div><dt>Account</dt><dd>{{ $claimingTicket['account_name'] ?: 'Account to confirm' }}</dd></div>
                        <div><dt>Machine</dt><dd>{{ $claimMachine ?: 'Equipment to confirm' }}</dd></div>
                        <div><dt>Subject</dt><dd>{{ $claimingTicket['subject_text'] ?: $claimingTicket['name'] }}</dd></div>
                        <div>
                            <dt>Description</dt>
                            <dd><span class="ws-claim-desc">{{ $claimDescription ?: 'No description recorded.' }}</span></dd>
                        </div>
                    </dl>
                </div>
                <footer class="ws-claim-foot">
                    <span class="ws-hand">Almost yours!</span>
                    <div class="ws-claim-actions">
                        <button type="button" class="ws-btn ws-btn--plain" @click="$el.closest('dialog').close()">Cancel</button>
                        <button type="button" class="ws-btn ws-btn--green" wire:click="confirmClaim" wire:loading.attr="disabled">
                            <span class="ws-btn-inline" wire:loading.remove wire:target="confirmClaim">
                                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="vertical-align:-3px;margin-right:6px;"><circle cx="12" cy="12" r="9"/><path d="M8 12l3 3 5-6"/></svg>
                                Confirm claim
                            </span>
                            <span wire:loading wire:target="confirmClaim">Claiming&hellip;</span>
                        </button>
                    </div>
                </footer>
            </div>
        </dialog>
    @endif

    @if($transferTicketId)
        <div class="ws-modal" role="dialog" aria-modal="true" aria-labelledby="transfer-title">
            <div class="ws-modal-card">
                <span class="ws-eb">Transfer ticket</span>
                <h2 id="transfer-title">{{ $transferTicketName }}</h2>
                <p class="ws-mut ws-sm" style="margin-top:4px;">Hand this ticket to another service engineer.</p>

                <div class="ws-field" style="margin-top:16px;">
                    <label for="transfer-target">Send to</label>
                    <select class="ws-select" id="transfer-target" wire:model.live="transferToUserId">
                        <option value="">Choose a teammate&hellip;</option>
                        @foreach($transferTargets as $target)
                            <option value="{{ $target['id'] }}" @disabled(!$target['assignable'])>{{ $target['name'] }}@if($target['region']) &middot; {{ $target['region'] }}@endif</option>
                        @endforeach
                    </select>
                </div>
                <div class="ws-field">
                    <span class="ws-label">Scope</span>
                    <div class="ws-chips">
                        <button type="button" class="ws-chip-btn" wire:click="setTransferScope('same')" style="{{ $transferScope === 'same' ? 'background:var(--green-pale)' : '' }}">Same region</button>
                        <button type="button" class="ws-chip-btn" wire:click="setTransferScope('all')" style="{{ $transferScope === 'all' ? 'background:var(--green-pale)' : '' }}">All regions</button>
                    </div>
                </div>
                <div class="ws-actions">
                    <button type="button" class="ws-btn ws-btn--plain" wire:click="cancelTransfer">Cancel</button>
                    <button type="button" class="ws-btn" wire:click="requestTransfer" wire:loading.attr="disabled">Send transfer request</button>
                </div>
            </div>
        </div>
    @endif
</div>
