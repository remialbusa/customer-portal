<?php

use App\Livewire\Forms\LoginForm;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest-access')] class extends Component
{
    public LoginForm $form;

    /**
     * Handle an incoming authentication request.
     */
    public function login(): void
    {
        $this->validate();

        $this->form->authenticate();

        Session::regenerate();

        $user = auth()->user();
        $this->redirectIntended(
            default: route($user->homeRoute(), absolute: false),
            navigate: true
        );
    }
}; ?>

<section class="ga-card" aria-labelledby="ga-title">
    <p class="ga-eyebrow">Account access</p>
    <h1 id="ga-title">Sign in</h1>
    <p class="ga-lede">Use the account connected to your laboratory or hospital site.</p>

    @if (session('status'))
        <div class="ga-alert" role="status"><strong>Notice.</strong> {{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="ga-alert" role="alert"><strong>Could not sign in.</strong> {{ $errors->first() }}</div>
    @endif

    <form class="ga-form" wire:submit="login">
        <div class="ga-field">
            <label for="al-email">Your email address</label>
            <input class="ga-input" id="al-email" name="email" type="email" wire:model="form.email"
                   autocomplete="username" inputmode="email" autocapitalize="none" spellcheck="false" required autofocus
                   @error('form.email') aria-invalid="true" aria-describedby="al-email-error" @enderror>
            @error('form.email') <p class="ga-field-hint" id="al-email-error">{{ $message }}</p> @enderror
        </div>

        <div class="ga-field">
            <label for="al-password">Password</label>
            <div class="ga-password">
                <input class="ga-input" id="al-password" name="password" type="password" wire:model="form.password"
                       autocomplete="current-password" required
                       @error('form.password') aria-invalid="true" aria-describedby="al-password-error" @enderror>
                <button class="ga-toggle" id="al-pw-toggle" type="button" aria-controls="al-password"
                        aria-label="Show password" hidden>Show</button>
            </div>
            @error('form.password') <p class="ga-field-hint" id="al-password-error">{{ $message }}</p> @enderror
        </div>

        <button class="ga-button ga-button--wide" type="submit" wire:loading.attr="disabled" wire:target="login">
            <span wire:loading.remove wire:target="login">Sign in</span>
            <span wire:loading wire:target="login">Signing in&hellip;</span>
        </button>

        <div class="ga-footrow">
            <label class="ga-check">
                <input type="checkbox" name="remember" value="1" wire:model="form.remember">
                <span>Remember me</span>
            </label>
            <div class="ga-links">
                <a href="{{ route('password.request') }}">Forgot password?</a>
                <a href="{{ route('help') }}">Need access?</a>
            </div>
        </div>
    </form>

    <hr class="ga-rule">
    <p class="ga-note">Access is provided by invitation. If you need an invitation, ask your laboratory coordinator or <a href="{{ route('help') }}">use Help &amp; Support</a>.</p>

    <script>
        (function () {
            var button = document.getElementById('al-pw-toggle');
            var input = document.getElementById('al-password');
            if (!button || !input) return;
            button.hidden = false;
            button.addEventListener('click', function () {
                var show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                button.textContent = show ? 'Hide' : 'Show';
                button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            });
        })();
    </script>
</section>
