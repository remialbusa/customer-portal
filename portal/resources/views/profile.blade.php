@php
    $profileUser = auth()->user();
@endphp
@if ($profileUser->isCustomer() || $profileUser->isTsp())
    @php
        $isCustomer = $profileUser->isCustomer();
        $identity = $profileUser->account_name ?: 'Your laboratory';
        $role = $profileUser->isFse() ? 'Field service engineer' : 'IT specialist';
        $region = $profileUser->region ?: 'Not recorded';
        $team = $profileUser->team ?: 'Not recorded';
        $branch = $profileUser->branch ?: 'Not recorded';
        $initials = collect(preg_split('/\s+/u', trim($profileUser->name), -1, PREG_SPLIT_NO_EMPTY))
            ->take(2)->map(fn ($name) => mb_substr($name, 0, 1))->join('');
    @endphp

    <x-app-layout>
        <x-slot:documentTitle>Your profile</x-slot:documentTitle>
        <div class="profile-workspace">
            <header class="profile-heading">
                <p class="profile-kicker">Account</p>
                <h1>Your <em>profile.</em></h1>
                <p>{{ $isCustomer ? "Keep your details up to date and save your machines for future requests." : "Keep your contact details and password up to date." }}</p>
            </header>

            <article class="profile-pass {{ $isCustomer ? 'profile-pass--customer' : '' }}">
                <div class="profile-pass-heading">
                    <span>{{ $isCustomer ? 'Customer account' : 'Technician badge' }}</span>
                    <span>{{ $isCustomer ? $branch : ($profileUser->isFse() ? 'FSE' : 'ITS') }}</span>
                </div>
                <div class="profile-pass-body">
                    <div class="profile-pass-identity">
                        <span class="profile-avatar" aria-hidden="true">{{ $initials ?: '?' }}</span>
                        <div>
                            <h2>{{ $profileUser->name }}</h2>
                            @unless ($isCustomer)
                                <p>{{ $role }}</p>
                            @endunless
                        </div>
                    </div>
                    <dl class="profile-pass-facts">
                        @if ($isCustomer)
                            <div><dt>Laboratory</dt><dd>{{ $identity }}</dd></div>
                            <div><dt>Branch</dt><dd>{{ $branch }}</dd></div>
                        @else
                            <div><dt>Role</dt><dd>{{ $role }}</dd></div>
                            <div><dt>Region</dt><dd>{{ $region }}</dd></div>
                            <div><dt>Team</dt><dd>{{ $team }}</dd></div>
                        @endif
                    </dl>
                </div>
                <footer class="profile-pass-footer">
                    <span class="profile-pass-bars" aria-hidden="true"></span>
                    @if ($isCustomer)
                        <span>Your account pass</span>
                    @elseif ($profileUser->monday_id)
                        <span class="profile-pass-linked">Linked to Monday.com</span>
                    @endif
                </footer>
            </article>

            <livewire:profile.update-profile-information-form />
            <livewire:profile.update-password-form />
            @if ($isCustomer)
                <div id="my-machines" class="profile-machines"><livewire:profile.manage-machines-form /></div>
            @endif
            <div class="profile-account-access">
                @include('profile.partials.request-deletion-card')
            </div>
        </div>
    </x-app-layout>
@else
<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-xs font-semibold tracking-widest uppercase text-base-content/50 mb-1">
                Account
            </p>
            <h2 class="font-semibold text-2xl text-base-content leading-tight">
                {{ __('Profile') }}
            </h2>
        </div>
    </x-slot>

    <div class="py-2">
        <div class="max-w-7xl mx-auto sm:px-4 lg:px-6 space-y-6">
            <div class="max-w-xl">
                <livewire:profile.update-profile-information-form />
            </div>

            <div class="max-w-xl">
                <livewire:profile.update-password-form />
            </div>

            @if (auth()->user()->isCustomer())
                {{-- Customer-only: register / edit / remove the
                     equipment they have on file so the new-ticket
                     form can pre-fill brand, model, and serial. --}}
                <div class="max-w-3xl">
                    <livewire:profile.manage-machines-form />
                </div>
            @endif

            <div class="max-w-xl">
                @if (auth()->user()->isSuperAdmin())
                    {{-- Superadmins can self-delete directly. --}}
                    <livewire:profile.delete-user-form />
                @else
                    {{-- Customers / TSPs must file a request that a
                         superadmin reviews. Prevents accidental data
                         loss on the ticket / chat / audit history. --}}
                    @include('profile.partials.request-deletion-card')
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
@endif
