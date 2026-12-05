<?php

namespace App\Http\Requests\Auth;

use App\Models\MarketplaceCustomer;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'login' => ['sometimes', 'string'],
            'email' => ['sometimes', 'string'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Get the resolved login identifier (username or email).
     */
    public function getLoginIdentifier(): string
    {
        return trim((string) ($this->input('login') ?: $this->input('email')));
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $login = trim($this->getLoginIdentifier());
        if (empty($login)) {
            throw ValidationException::withMessages([
                'email' => ['Username or email is required.'],
            ]);
        }

        $password = (string) $this->input('password');
        $remember = $this->boolean('remember');

        // 1. Attempt authentication for Staff / Super Admin (User model)
        $authenticated = Auth::attempt(['email' => $login, 'password' => $password], $remember);
        if (! $authenticated) {
            $authenticated = Auth::attempt(['username' => $login, 'password' => $password], $remember);
        }

        if ($authenticated) {
            $user = Auth::user();
            if ($user && $user->status !== 'active') {
                Auth::logout();
                RateLimiter::hit($this->throttleKey());

                throw ValidationException::withMessages([
                    'email' => ['This account is suspended or inactive. Please contact system administrator.'],
                ]);
            }

            RateLimiter::clear($this->throttleKey());

            return;
        }

        // 2. Multi-Login Fallback: Check Marketplace Customer (Public Guest model)
        $customer = MarketplaceCustomer::where('email', $login)->first();
        if ($customer && Hash::check($password, $customer->password)) {
            if (! $customer->is_active) {
                RateLimiter::hit($this->throttleKey());

                throw ValidationException::withMessages([
                    'email' => ['This customer account has been deactivated. Please contact customer support.'],
                ]);
            }

            session(['marketplace_customer' => $customer]);
            RateLimiter::clear($this->throttleKey());

            return;
        }

        // 3. Failed both Staff and Guest authentication
        RateLimiter::hit($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => trans('auth.failed'),
        ]);
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->getLoginIdentifier()).'|'.$this->ip());
    }
}
