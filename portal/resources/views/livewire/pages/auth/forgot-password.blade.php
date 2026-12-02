<?php

use Illuminate\Support\Facades\Password;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest-access')] class extends Component
{
    public string $email = '';

    /**
     * Send a password reset link to the provided email address.
     */
    public function sendPasswordResetLink(): void
    {
        $this->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        $status = Password::sendResetLink(
            $this->only('email')
        );

        if ($status != Password::RESET_LINK_SENT) {
            $this->addError('email', __($status));

            return;
        }

        $this->reset('email');

        session()->flash('status', __($status));
    }
}; ?>

<section class="ga-card" aria-labelledby="ga-title">
    <p class="ga-eyebrow">Password recovery</p>
    <h1 id="ga-title">Forgot your password?</h1>
    <p class="ga-lede">Enter your account email and we'll send a password reset link.</p>

    @if (session('status'))
        <div class="ga-alert" role="status">{{ session('status') }}</div>
    @endif

    <form class="ga-form" wire:submit="sendPasswordResetLink">
        <div class="ga-field">
            <label for="email">Email</label>
            <input class="ga-input" wire:model="email" id="email" type="email" name="email"
                   required autofocus autocomplete="username"
                   @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            @error('email') <p class="ga-field-hint" id="email-error">{{ $message }}</p> @enderror
        </div>

        <button class="ga-button" type="submit" wire:loading.attr="disabled" wire:target="sendPasswordResetLink">
            <span wire:loading.remove wire:target="sendPasswordResetLink">Email password reset link</span>
            <span wire:loading wire:target="sendPasswordResetLink">Sending&hellip;</span>
        </button>
    </form>

    <hr class="ga-rule">
    <p class="ga-note"><a href="{{ route('login') }}">Back to sign in</a> &middot; <a href="{{ route('help') }}">Need access?</a></p>
</section>
