<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    private const MAX_ATTEMPTS = 5;

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /** Wrong email, wrong password and inactive account all give the same message. */
    public function authenticate(): void
    {
        $key = Str::lower($this->string('email')).'|'.$this->ip();

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            throw ValidationException::withMessages([
                'email' => 'Too many attempts. Try again in '.RateLimiter::availableIn($key).' seconds.',
            ]);
        }

        if (! Auth::attempt([...$this->only('email', 'password'), 'is_active' => true])) {
            RateLimiter::hit($key);

            throw ValidationException::withMessages([
                'email' => 'The email or password is incorrect, or the account is inactive.',
            ]);
        }

        RateLimiter::clear($key);
    }
}
