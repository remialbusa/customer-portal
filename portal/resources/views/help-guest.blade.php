@extends('layouts.guest-access')

@section('title', 'Help & support')

@section('content')
    <section class="ga-card ga-card--wide" aria-labelledby="ga-title">
        <p class="ga-eyebrow">Help &amp; support</p>
        <h1 id="ga-title">Getting access to the portal</h1>
        <p class="ga-lede">Accounts are provisioned by MC BioTechnical Solutions for customer laboratory and hospital teams.</p>

        <div class="ga-help-list">
            <div class="ga-help-group">
                <details open>
                    <summary>How do I get an account?</summary>
                    <p>Accounts are provisioned by MC BioTechnical Solutions. If your organization is a customer and you cannot sign in, contact your service coordinator &mdash; they will set you up with your work email and a first password.</p>
                </details>
                <details>
                    <summary>I have a password but cannot sign in.</summary>
                    <p>Make sure you are using your work email and the password issued to you. If you forgot it, use the <a href="{{ route('password.request') }}">Forgot password</a> link on the sign-in page and follow the emailed reset link.</p>
                </details>
                <details>
                    <summary>What can I do inside the portal?</summary>
                    <p>Customers open and track service tickets and talk to their assigned engineer. Technicians claim, work, and report on tickets. Everything is mirrored to Monday.com, our system of record.</p>
                </details>
            </div>
        </div>

        <hr class="ga-rule">

        <a class="ga-button ga-button--wide" href="{{ route('login') }}">Back to sign in</a>
        <p class="ga-note">If your invitation is missing or expired, contact your service coordinator or use the sign-in page to request help.</p>
    </section>
@endsection
