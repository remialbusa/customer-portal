@php
    $wsUser = auth()->user();
    $wsCustomer = $wsUser->isCustomer();
    $wsRoleLabel = $wsCustomer ? 'Customer' : ($wsUser->isFse() ? 'Field service engineer' : 'IT specialist');
    $wsInitials = collect(explode(' ', trim($wsUser->name)))->filter()->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->join('');
    $wsHome = $wsCustomer ? route('dashboard') : route('tsp.dashboard');
    $wsIs = fn (array $names) => request()->routeIs(...$names);
    $wsNav = [
        ['label' => 'Dashboard', 'url' => $wsHome, 'active' => $wsIs(['dashboard', 'tsp.dashboard'])],
        ['label' => 'Help & support', 'url' => route('help'), 'active' => $wsIs(['help'])],
    ];
@endphp

<div x-data="{
    observer: null,
    init() {
        const badge = $el.querySelector('[data-alert-badge]');
        const header = $el.querySelector('.ws-header');
        const sync = () => {
            const count = header.querySelector('.ws-badge-count')?.textContent.trim() || '';
            badge.textContent = count;
            badge.hidden = !count;
        };
        sync();
        this.observer = new MutationObserver(sync);
        this.observer.observe(header, { childList: true, subtree: true, characterData: true });
    },
    destroy() { this.observer?.disconnect(); }
}">
<header class="ws-header">
    <div class="ws-header-inner">
        <a class="ws-brand" href="{{ $wsHome }}" aria-label="MC BioTechnical Solutions Inc. workspace">
            <img src="{{ asset('images/brand/mcbio-logo.png') }}" alt="MC BioTechnical Solutions Inc." width="150" height="37">
        </a>

        <nav class="ws-nav" aria-label="Main">
            @foreach ($wsNav as $item)
                <a href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif>{{ $item['label'] }}</a>
            @endforeach
        </nav>

        @unless($wsCustomer && $wsIs(['dashboard', 'tickets.show']))
        <span class="ws-mobile-chip" title="{{ $wsCustomer ? \Illuminate\Support\Str::upper($wsUser?->account_name ?: 'Your laboratory') : strtoupper($wsRoleLabel) }}">{{ $wsCustomer ? ($wsUser?->account_name ?: 'Your laboratory') : strtoupper($wsRoleLabel) }}</span>
        @endunless

        <div class="ws-head-right">
            @if ($wsCustomer)
                <a class="ws-btn ws-btn--green ws-btn--sm ws-cta-desktop" href="{{ route('tickets.create') }}">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    New request
                </a>
            @else
                <span class="ws-role">{{ strtoupper($wsRoleLabel) }}@if ($wsUser?->region) &middot; {{ $wsUser->region }}@endif</span>
            @endif

            <livewire:bell :workspace="true" />

            <details class="ws-account">
                <summary aria-label="Account menu">
                    <span class="ws-avatar {{ $wsCustomer ? '' : 'ws-avatar--green' }}" aria-hidden="true">{{ $wsInitials ?: '?' }}</span>
                    <span class="ws-account-name">{{ explode(' ', trim((string) $wsUser?->name))[0] ?? '' }}</span>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                </summary>
                <div class="ws-account-panel">
                    <div class="ws-account-id">
                        <strong>{{ $wsUser?->name }}</strong>
                        <span>{{ $wsUser?->email }}</span>
                    </div>
                    @if ($wsCustomer)
                        <a href="{{ route('customer.requests') }}">My requests</a>
                        <a href="{{ route('customer.equipment') }}">My machines</a>
                    @else
                        <a href="{{ route('tsp.reports') }}">Service reports</a>
                    @endif
                    <a href="{{ route('profile') }}">Profile</a>
                    <a href="{{ route('help') }}">Help &amp; support</a>
                    <form method="GET" action="{{ route('tickets.go') }}" role="search" class="ws-account-search">
                        <label class="ws-sr" for="workspace-ticket-search">Find a ticket</label>
                        <input id="workspace-ticket-search" name="q" type="search" placeholder="Find a ticket">
                        <button type="submit" class="ws-btn ws-btn--sm">Find</button>
                    </form>
                    <button type="button" class="ws-signout" wire:click="logout">Sign out</button>
                </div>
            </details>
        </div>
    </div>
</header>

<nav class="ws-tabs {{ $wsCustomer ? '' : 'ws-tabs--four' }}" aria-label="Mobile">
    <a href="{{ $wsHome }}" @if ($wsIs(['dashboard', 'tsp.dashboard'])) aria-current="page" @endif>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/></svg>
        Home
    </a>
    <button type="button" id="ws-alert-trigger" onclick="event.stopPropagation(); window.dispatchEvent(new CustomEvent('bell-open'))">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
        <span class="ws-tab-badge" data-alert-badge wire:ignore hidden></span>
        Alerts
    </button>
    @if ($wsCustomer)
        <a href="{{ route('tickets.create') }}" aria-label="New request">
            <span class="ws-tab-new">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            </span>
            <span>New</span>
        </a>
    @endif
    <a href="{{ route('help') }}" @if ($wsIs(['help'])) aria-current="page" @endif>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M9.5 9a2.5 2.5 0 1 1 3.6 2.3c-.7.4-1.1.9-1.1 1.7"/><path d="M12 17h.01"/></svg>
        Help
    </a>
    <a href="{{ route('profile') }}" @if ($wsIs(['profile'])) aria-current="page" @endif>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M5 20c.7-3.4 3.4-5.5 7-5.5s6.3 2.1 7 5.5"/></svg>
        Profile
    </a>
</nav>

</div>
