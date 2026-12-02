<?php

use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Volt\Component;

new #[Layout('layouts.guest-access')] class extends Component
{
    #[Locked]
    public string $token = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';

    /**
     * Mount the component.
     */
    public function mount(string $token): void
    {
        $this->token = $token;

        $this->email = request()->string('email');
    }

    /**
     * Reset the password for the given user.
     */
    public function resetPassword(): void
    {
        $this->validate([
            'token' => ['required'],
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string', 'confirmed', Rules\Password::defaults()],
        ]);

        $status = Password::reset(
            $this->only('email', 'password', 'password_confirmation', 'token'),
            function ($user) {
                $user->forceFill([
                    'password' => Hash::make($this->password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status != Password::PASSWORD_RESET) {
            $this->addError('email', __($status));

            return;
        }

        Session::flash('status', __($status));

        $this->redirectRoute('login', navigate: true);
    }
}; ?>

<section class="ga-card" aria-labelledby="ga-title">
    <p class="ga-eyebrow">Password recovery</p>
    <h1 id="ga-title">Reset your password</h1>

    @if (session('status'))
        <div class="ga-alert" role="status">{{ session('status') }}</div>
    @endif

    <form class="ga-form" wire:submit="resetPassword">
        <div class="ga-field">
            <label for="email">Email</label>
            <input class="ga-input" wire:model="email" id="email" type="email" name="email"
                   required autofocus autocomplete="username"
                   @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            @error('email') <p class="ga-field-hint" id="email-error">{{ $message }}</p> @enderror
        </div>

        <div class="ga-field">
            <label for="password">Password</label>
            <input class="ga-input" wire:model="password" id="password" type="password" name="password"
                   required autocomplete="new-password"
                   @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
            @error('password') <p class="ga-field-hint" id="password-error">{{ $message }}</p> @enderror
        </div>

        <div class="ga-field">
            <label for="password_confirmation">Confirm password</label>
            <input class="ga-input" wire:model="password_confirmation" id="password_confirmation" type="password"
                   name="password_confirmation" required autocomplete="new-password"
                   @error('password_confirmation') aria-invalid="true" aria-describedby="confirmation-error" @enderror>
            @error('password_confirmation') <p class="ga-field-hint" id="confirmation-error">{{ $message }}</p> @enderror
        </div>

        <button class="ga-button" type="submit" wire:loading.attr="disabled" wire:target="resetPassword">
            <span wire:loading.remove wire:target="resetPassword">Reset password</span>
            <span wire:loading wire:target="resetPassword">Saving&hellip;</span>
        </button>
    </form>

    <hr class="ga-rule">
    <p class="ga-note"><a href="{{ route('login') }}">Back to sign in</a></p>
</section>
