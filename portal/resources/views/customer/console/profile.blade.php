@extends('layouts.workspace')
@section('title','Profile')
@section('content')
@php
    $customer = auth()->user();
    $initials = collect(explode(' ', trim((string) $customer->name)))->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->join('');
@endphp
<div class="ws-profile-page ws-profile-customer">
    <div class="ws-ticket-head ws-page-column">
        <span class="ws-eb">Account</span>
        <h1>Your <em>profile.</em></h1>
        <p class="ws-mut">Keep your details tidy once and we'll fill in the rest for you.</p>
    </div>

    <div class="ws-wrap ws-page-column ws-profile-body">
        <div class="ws-stack">
            <article class="tix ws-account-pass" style="--b:#2a6a3a;transform:none;margin-bottom:0">
                <div class="tx-h">
                    <span>Customer account</span>
                    <span>Customer</span>
                </div>
                <div class="tx-b">
                    <div class="ws-profile-identity">
                        <span class="av" style="width:64px;height:64px;font-size:26px">{{ $initials ?: '?' }}</span>
                        <div>
                            <h2 style="font-size:28px">{{ $customer->name }}</h2>
                            <div class="mut">{{ $customer->account_name ?: 'Your laboratory' }}</div>
                        </div>
                    </div>
                    <div class="tx-f">
                        <div><span class="l">Hospital</span><b>{{ $customer->account_name ?: 'Your laboratory' }}</b></div>
                        <div><span class="l">Branch</span><b>{{ $customer->branch ?: 'Not recorded' }}</b></div>
                        @if(isset($requestCount))<div><span class="l">Requests</span><b>{{ $requestCount }}</b></div>@endif
                    </div>
                </div>
                <div class="tx-p"></div>
                <div class="tx-s">
                    <div class="tx-bc">
                        <div>
                            <svg width="63" height="34" viewBox="0 0 63 34" fill="#0b2240" aria-hidden="true">
                                <rect x="0" y="0" width="3" height="34"></rect><rect x="9" y="0" width="1" height="34"></rect>
                                <rect x="15" y="0" width="1" height="34"></rect><rect x="21" y="0" width="3" height="34"></rect>
                                <rect x="30" y="0" width="1" height="34"></rect><rect x="36" y="0" width="1" height="34"></rect>
                                <rect x="42" y="0" width="3" height="34"></rect><rect x="51" y="0" width="1" height="34"></rect>
                                <rect x="57" y="0" width="1" height="34"></rect>
                            </svg>
                            <small>Your account pass</small>
                        </div>
                    </div>
                </div>
            </article>

            <section class="ws-card ws-card--pad">
                <h2>About you</h2>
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

            <section class="ws-card ws-card--pad">
                <h2>My machines</h2>
                <p class="ws-mut ws-sm">Save a machine once and skip the typing on every new request.</p>
                <div class="ws-form-card ws-profile-machines">
                    <livewire:profile.manage-machines-form />
                </div>
            </section>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="ws-btn ws-btn--plain w-full">Sign out</button>
            </form>

            <section class="ws-card ws-card--pad ws-profile-danger">
                <h2>Delete account</h2>
                <p class="ws-mut ws-sm">Our admin team handles this to keep your ticket history safe. Send a request and we'll confirm by email.</p>
                <div class="ws-form-card">
                    @if($customer->isSuperAdmin())
                        <livewire:profile.delete-user-form />
                    @else
                        @include('profile.partials.request-deletion-card')
                    @endif
                </div>
            </section>
        </div>
    </div>
</div>
@endsection
