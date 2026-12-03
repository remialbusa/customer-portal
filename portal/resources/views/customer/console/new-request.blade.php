@extends('layouts.workspace')
@section('title','New request')
@section('content')
@php
    $machineValue = (string) old('machine_id', $selectedMachine);
    $requestType = old('request_type', 'Request (Non-urgent)');
    $subjectValue = old('subject', '');
    $brandValue = old('brand', '');
    $modelValue = old('model', '');
    $serialValue = old('serial', '');
    $quickPicks = ['No connection with LIS', 'Error on screen', "Won't start", 'Strange noise'];
@endphp

<form method="post" action="{{ route('tickets.store') }}" x-data="{ subject: @js($subjectValue), machine: @js($machineValue) }">
    @csrf

    <div class="ws-ticket-head ws-page-column" style="padding-bottom:0;">
        <span class="ws-eb">New service request</span>
        <h1 style="margin-top:12px;">Tell us <em>what's going on.</em></h1>
        <p class="ws-mut" style="margin-top:14px;font-size:18px;max-width:52ch;">No tech talk needed. We'll take it from here and usually reply within a few hours.</p>
    </div>

    <div class="ws-wrap ws-page-column" style="padding-top:28px;padding-bottom:72px;">
        @if(session('duplicate_tickets'))
            <p class="ws-notice ws-notice--warn"><a href="#open-duplicates">Review possible duplicate requests below.</a></p>
        @endif
        @if($errors->any())
            <div class="ws-notice ws-notice--warn" role="alert">{{ $errors->first() }}</div>
        @endif

        <section class="ws-card ws-card--pad ws-machine-step" style="margin-bottom:20px;">
            <span class="ws-eb">Step 1 of 3</span>
            <h2 style="font-size:22px;margin:6px 0 16px;">Which machine needs help?</h2>
            <div class="ws-seg">
                @foreach($machines as $machine)
                    <label>
                        <input type="radio" name="machine_id" value="{{ $machine->id }}" x-model="machine" @checked($machineValue === (string) $machine->id)>
                        <span class="ws-rad" aria-hidden="true"></span>
                        <span>
                            {{ $machine->nickname ?: trim($machine->brand.' '.$machine->model) }}
                            <small>{{ trim($machine->brand.' '.$machine->model) }}@if($machine->serial_number) &middot; {{ $machine->serial_number }}@endif</small>
                        </span>
                    </label>
                @endforeach
                <label>
                    <input type="radio" name="machine_id" value="" x-model="machine" @checked($machineValue === '')>
                    <span class="ws-rad" aria-hidden="true"></span>
                    <span>
                        Another machine
                        <small>Enter the make and model below.</small>
                    </span>
                </label>
            </div>

            <div class="ws-form-grid ws-manual-fields" style="margin-top:16px;">
                <div class="ws-field">
                    <label for="manual-brand">Brand</label>
                    <input class="ws-input" id="manual-brand" type="text" name="brand" value="{{ $brandValue }}" maxlength="120" autocomplete="off" :disabled="machine !== ''">
                    @error('brand')<p class="ws-error">{{ $message }}</p>@enderror
                </div>
                <div class="ws-field">
                    <label for="manual-model">Model</label>
                    <input class="ws-input" id="manual-model" type="text" name="model" value="{{ $modelValue }}" maxlength="120" autocomplete="off" :disabled="machine !== ''">
                    @error('model')<p class="ws-error">{{ $message }}</p>@enderror
                </div>
                <div class="ws-field" style="grid-column:1/-1;">
                    <label for="manual-serial">Serial number (optional)</label>
                    <input class="ws-input" id="manual-serial" type="text" name="serial" value="{{ $serialValue }}" maxlength="120" autocomplete="off" :disabled="machine !== ''">
                    @error('serial')<p class="ws-error">{{ $message }}</p>@enderror
                </div>
            </div>
        </section>

        <section class="ws-card ws-card--pad" style="margin-bottom:20px;">
            <span class="ws-eb">Step 2 of 3</span>
            <h2 style="font-size:22px;margin:6px 0 16px;">What's going on?</h2>

            <div class="ws-field">
                <span class="ws-label">Quick picks</span>
                <div class="ws-chips" style="margin-top:8px;">
                    @foreach($quickPicks as $pick)
                        <button type="button" class="ws-chip-btn" @click="subject = @js($pick)">{{ $pick }}</button>
                    @endforeach
                </div>
            </div>

            <div class="ws-field">
                <label for="request-subject">Subject</label>
                <input class="ws-input" id="request-subject" type="text" required name="subject" x-model="subject" maxlength="255" placeholder="e.g. BC-6800 shows error E-104 on startup">
            </div>

            <div class="ws-field">
                <label for="request-description">Tell us more</label>
                <textarea class="ws-textarea" id="request-description" name="description" required maxlength="5000" placeholder="When did it start? Any error messages? No tech talk needed.">{{ old('description') }}</textarea>
                <p class="ws-hint">The more we know, the faster we can help.</p>
            </div>

        </section>

        <section class="ws-card ws-card--pad" style="margin-bottom:20px;">
            <span class="ws-eb">Step 3 of 3</span>
            <h2 style="font-size:22px;margin:6px 0 16px;">How urgent is it?</h2>
            <div class="ws-choice-grid">
                <label class="ws-seg">
                    <input type="radio" name="request_type" value="Request (Non-urgent)" @checked($requestType === 'Request (Non-urgent)') required>
                    <span class="ws-rad" aria-hidden="true"></span>
                    <span>Request (Non-urgent)</span>
                </label>
                <label class="ws-seg">
                    <input type="radio" name="request_type" value="Repair (Urgent)" @checked($requestType === 'Repair (Urgent)')>
                    <span class="ws-rad" aria-hidden="true"></span>
                    <span>Repair (Urgent)</span>
                </label>
            </div>
            @error('request_type')<p class="ws-error">{{ $message }}</p>@enderror
        </section>

        <div class="ws-actions">
            <a class="ws-btn ws-btn--plain" href="{{ route('dashboard') }}">Cancel</a>
            <button class="ws-btn ws-btn--green" type="submit">Send request</button>
        </div>
        <p class="ws-hint" style="text-align:center;margin-top:16px;">
            We'll email {{ $user->email }} as soon as a technician picks this up.
        </p>
    </div>
</form>
<div id="open-duplicates" class="ws-wrap ws-page-column">@include('customer.tickets.duplicate-notice')</div>
@endsection
