@extends('layouts.workspace')
@section('title','Help & support')
@section('content')
@php
    $isCustomer = auth()->user()->isCustomer();
@endphp

<div class="ws-ticket-head ws-page-column" style="padding-bottom:4px;">
    <span class="ws-eb">Support center</span>
    <h1 style="margin-top:10px;">How can <em>we help?</em></h1>
    <p class="ws-mut" style="margin-top:12px;font-size:18px;">Quick answers about tickets, your account and notifications.</p>
</div>

<div class="ws-wrap ws-page-column" style="padding-top:20px;padding-bottom:72px;" data-help>
    <div class="ws-field">
        <label for="help-search">Search help articles</label>
        <input class="ws-input" id="help-search" type="search" placeholder='Try "password" or "status"'
               oninput="const q=this.value.toLowerCase().trim(); this.closest('[data-help]').querySelectorAll('details[data-help-item]').forEach(d=>{ d.style.display = (!q || d.textContent.toLowerCase().includes(q)) ? '' : 'none'; });">
    </div>

    @if($isCustomer)
        <h2 style="font-size:22px;margin:24px 0 12px;">Your tickets</h2>
        <details class="ws-accordion" data-help-item open>
            <summary>What do the ticket statuses mean?</summary>
            <div class="ws-accordion-body">Received: we have your request and are assigning a technician. In progress: a technician is working on it. Awaiting parts: we need a part before the visit can continue. Completed: the work is done.</div>
        </details>
        <details class="ws-accordion" data-help-item>
            <summary>I need an update or the same problem continues.</summary>
            <div class="ws-accordion-body">Open the existing request from My requests. Open Chat with support to add a message while the ticket is active.</div>
        </details>
        <details class="ws-accordion" data-help-item>
            <summary>Our equipment isn't listed.</summary>
            <div class="ws-accordion-body">Choose "Another machine" and describe what happened. You can still send a request. Use My machines in your account menu to keep your equipment records current.</div>
        </details>

        <h2 style="font-size:22px;margin:24px 0 12px;">Account &amp; password</h2>
        <details class="ws-accordion" data-help-item>
            <summary>I forgot my password. What do I do?</summary>
            <div class="ws-accordion-body"><a class="ws-link" href="{{ route('password.request') }}" style="color:var(--green);font-weight:600;">Open password recovery</a>.</div>
        </details>
        <details class="ws-accordion" data-help-item>
            <summary>Why does the bell say I use a temporary password?</summary>
            <div class="ws-accordion-body">That notice appears while your account still uses the password we set up for you. Choose Set password to pick one of your own, then the notice disappears.</div>
        </details>
        <details class="ws-accordion" data-help-item>
            <summary>How do I register my equipment?</summary>
            <div class="ws-accordion-body">Open My machines from your account menu. Add the nickname, brand, model and serial number once, then choose it from the list on every new request.</div>
        </details>
        <details class="ws-accordion" data-help-item>
            <summary>I can't see a colleague's request.</summary>
            <div class="ws-accordion-body">Requests belong to individual accounts. Ask your laboratory coordinator to arrange appropriate access. Sign out when leaving a shared workstation.</div>
        </details>

        <h2 style="font-size:22px;margin:24px 0 12px;">Notifications</h2>
        <details class="ws-accordion" data-help-item>
            <summary>What does the bell badge count?</summary>
            <div class="ws-accordion-body">The badge counts unread notifications, including ticket updates and the pinned temporary-password reminder. Opening a notification marks it read.</div>
        </details>
        <details class="ws-accordion" data-help-item>
            <summary>Do notifications arrive instantly?</summary>
            <div class="ws-accordion-body">The bell refreshes on its own while you are signed in. If real-time broadcasting is not configured, updates appear within about 45 seconds.</div>
        </details>
    @else
        <h2 style="font-size:22px;margin:24px 0 12px;">Your queue</h2>
        <details class="ws-accordion" data-help-item open>
            <summary>How does the service team pick up a request?</summary>
            <div class="ws-accordion-body">Open Dashboard to view assigned work or your regional unclaimed pool. Claim a request before taking ownership, use its conversation for customer updates, and keep internal notes separate.</div>
        </details>
        <details class="ws-accordion" data-help-item>
            <summary>Where do service reports and offline work go?</summary>
            <div class="ws-accordion-body">Create a report from the request. The report retains the service fields, signatures, and queued submission workflow. Check its saved and sync status before closing the page.</div>
        </details>

        <h2 style="font-size:22px;margin:24px 0 12px;">Account &amp; password</h2>
        <details class="ws-accordion" data-help-item>
            <summary>I forgot my password. What do I do?</summary>
            <div class="ws-accordion-body"><a href="{{ route('password.request') }}" style="color:var(--green);font-weight:600;">Open password recovery</a>.</div>
        </details>
        <details class="ws-accordion" data-help-item>
            <summary>Why does the bell say I use a temporary password?</summary>
            <div class="ws-accordion-body">That notice appears while your account still uses the password we set up for you. Choose Set password to pick one of your own, then the notice disappears.</div>
        </details>
    @endif

    <div class="ws-panel" style="margin-top:28px;">
        <div>
            <span class="ws-hand">Still stuck?</span>
            <p>{{ $isCustomer ? 'Reply on your ticket or contact your service coordinator. They can see the same ticket you see.' : 'Reply on the ticket or ask your service coordinator. They can see the same queue you see.' }}</p>
        </div>
    </div>
</div>
@endsection
