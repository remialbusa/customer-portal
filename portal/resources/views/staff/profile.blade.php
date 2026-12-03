@extends('layouts.workspace')
@section('title','Profile')
@section('content')
@php
    $staff = auth()->user();
    $roleLabel = match ($staff->role) {
        'fse' => 'Field service engineer',
        'its' => 'IT specialist',
        default => ucfirst((string) $staff->role),
    };
    $roleCode = match ($staff->role) {
        'fse' => 'FSE',
        'its' => 'ITS',
        default => strtoupper((string) $staff->role),
    };
    $region = $staff->region ?: 'Not recorded';
    $team = $staff->team ?: 'Not recorded';
    $initials = collect(explode(' ', trim((string) $staff->name)))->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->join('');
    $linked = ! empty($staff->monday_id);
@endphp
<div class="ws-profile-page ws-profile-staff">
    <div class="ws-ticket-head ws-page-column">
        <span class="ws-eb">Account</span>
        <h1>Your <em>profile.</em></h1>
        <p class="ws-mut">Keep your contact details and password up to date. Your role and region are set by your admin.</p>
    </div>

    <div class="ws-wrap ws-page-column ws-profile-body">
        <div class="ws-stack">
            <article class="tix" style="--b:#0b2240;transform:none;margin-bottom:0">
                <div class="tx-h">
                    <span>Technician badge</span>
                    <span>{{ $roleCode }} &middot; {{ $region }}</span>
                </div>
                <div class="tx-b">
                    <div class="ws-profile-identity">
                        <span class="av" style="width:64px;height:64px;font-size:26px">{{ $initials ?: '?' }}</span>
                        <div>
                            <h2 style="font-size:28px">{{ $staff->name }}</h2>
                            <div class="mut">{{ $roleLabel }} &middot; {{ $region }}</div>
                        </div>
                    </div>
                    <div class="tx-f">
                        <div><span class="l">Role</span><b>{{ $roleLabel }}</b></div>
                        <div><span class="l">Region</span><b>{{ $region }}</b></div>
                        <div><span class="l">Team</span><b>{{ $team }}</b></div>
                    </div>
                </div>
                <div class="tx-p" style="--pl:#f3f0e6"></div>
                <div class="tx-s">
                    <div class="tx-bc">
                        <div>
                            <svg width="99" height="34" viewBox="0 0 99 34" preserveAspectRatio="none" fill="#0b2240" aria-hidden="true">
                                <rect x="0" y="0" width="2" height="34"></rect><rect x="7" y="0" width="2" height="34"></rect>
                                <rect x="14" y="0" width="2" height="34"></rect><rect x="21" y="0" width="1" height="34"></rect>
                                <rect x="27" y="0" width="1" height="34"></rect><rect x="33" y="0" width="2" height="34"></rect>
                                <rect x="40" y="0" width="2" height="34"></rect><rect x="47" y="0" width="2" height="34"></rect>
                                <rect x="54" y="0" width="1" height="34"></rect><rect x="60" y="0" width="1" height="34"></rect>
                                <rect x="66" y="0" width="2" height="34"></rect><rect x="73" y="0" width="2" height="34"></rect>
                                <rect x="80" y="0" width="2" height="34"></rect><rect x="87" y="0" width="1" height="34"></rect>
                                <rect x="93" y="0" width="1" height="34"></rect>
                            </svg>
                            <small>{{ $roleCode }}-{{ strtoupper(str_replace(' ', '', $region)) }}</small>
                        </div>
                        <span class="chip {{ $linked ? 'ok' : '' }}"><i></i>{{ $linked ? 'Linked to Monday.com' : 'Not linked to Monday.com' }}</span>
                    </div>
                </div>
            </article>

            <section class="ws-card ws-card--pad">
                <h2>Contact details</h2>
                <p class="ws-mut ws-sm">New email addresses need to be verified.</p>
                <div class="ws-form-card">
                    <livewire:profile.update-profile-information-form />
                </div>
            </section>

            <section class="ws-card ws-card--pad">
                <h2>Password</h2>
                <p class="ws-mut ws-sm">Tip: four random words make a strong password that's easy to remember.</p>
                <div class="ws-form-card">
                    <livewire:profile.update-password-form />
                </div>
            </section>

            <details class="ws-accordion ws-profile-secondary">
                <summary>Account access <span>Deletion request</span></summary>
                <div class="ws-accordion-body">
                    @include('profile.partials.request-deletion-card')
                </div>
            </details>

            <form method="post" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="ws-btn ws-btn--plain ws-btn--block">Sign out</button>
            </form>
        </div>
    </div>
</div>
@endsection
