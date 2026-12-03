<div
    class="ws-bell"
    x-data="{ open: false, closeBell() { this.open = false; const t = this.$refs.toggle; if (t && t.offsetParent) { t.focus(); } else { document.getElementById('ws-alert-trigger')?.focus(); } } }"
    wire:poll.45s="refreshBell"
    @bell-refresh.window="$wire.refreshBell()"
    @bell-open.window="open = true"
    @click.outside="open = false"
    @keydown.escape.window="if (open) closeBell()"
    @portal-panel-open.window="if ($event.detail !== 'notifications') open = false"
    @focusin.window="if (open && !$el.contains($event.target)) open = false"
>
    <div class="ws-sheet-scrim" :class="open ? 'is-open' : ''" @click="closeBell()" aria-hidden="true"></div>
    <button
        type="button"
        class="ws-icon-btn"
        :aria-expanded="open ? 'true' : 'false'"
        aria-label="Notifications{{ $this->unreadCount ? ', '.$this->unreadCount.' unread' : '' }}"
        aria-controls="portal-notifications"
        x-ref="toggle"
        @click="open = ! open; if (open) $dispatch('portal-panel-open', 'notifications')"
    >
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/>
            <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>
        </svg>
        @if ($this->unreadCount > 0)
            <span class="ws-badge-count" data-unread="{{ $this->unreadCount }}">{{ $this->unreadCount > 9 ? '9+' : $this->unreadCount }}</span>
        @endif
    </button>

    <div
        x-show="open"
        x-cloak
        data-island-panel
        id="portal-notifications"
        role="region"
        aria-label="Notifications"
        class="ws-bell-panel"
    >
        <div class="ws-bell-head">
            <strong>Notifications</strong>
            <span style="display:flex;align-items:center;gap:10px;">
                @if ($this->items && collect($this->items)->contains('unread', true))
                    <button type="button" wire:click="markAllRead" wire:loading.attr="disabled" class="ws-bell-allread">
                        Mark all read
                    </button>
                @endif
                <button type="button" class="ws-bell-close" aria-label="Close notifications" @click="closeBell()">&times;</button>
            </span>
        </div>

        @if ($this->passwordNotice)
            <div class="ws-bell-item is-unread" style="cursor: default;">
                <span class="ws-dot"></span>
                <span style="min-width:0;">
                    <span class="ws-bell-title">{{ $this->passwordNotice['title'] }}</span>
                    <span class="ws-bell-meta">{{ $this->passwordNotice['body'] }}</span>
                    <span style="display:flex;gap:14px;margin-top:8px;">
                        <a href="{{ $this->passwordNotice['url'] }}" wire:navigate style="font-weight:600;color:var(--green);font-size:13px;" @click="open = false">Set password</a>
                        <button type="button" wire:click="dismissPasswordNotice" style="background:none;border:0;padding:0;color:var(--muted);font-size:13px;cursor:pointer;">Set up later</button>
                    </span>
                </span>
            </div>
        @endif

        @forelse ($this->items as $item)
            <button type="button" wire:click="openNotification({{ $item['id'] }})" class="ws-bell-item {{ $item['unread'] ? 'is-unread' : '' }}">
                <span class="ws-dot {{ $item['unread'] ? '' : 'ws-dot--muted' }}"></span>
                <span style="min-width:0;">
                    <span class="ws-bell-title">{{ $item['title'] }}</span>
                    @if ($item['body'])<span class="ws-bell-meta">{{ $item['body'] }}</span>@endif
                    @if ($item['when'])<span class="ws-bell-meta">{{ $item['when'] }}</span>@endif
                </span>
            </button>
        @empty
            @unless ($this->passwordNotice)
                <p class="ws-bell-empty">You're all caught up.</p>
            @endunless
        @endforelse

        <div class="ws-bell-foot">
            <span class="ws-hand" style="font-size:22px;">That's everything!</span>
        </div>
    </div>
</div>
