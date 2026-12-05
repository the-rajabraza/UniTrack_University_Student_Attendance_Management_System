<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use App\Http\Requests\Concerns\SanitizesInput;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Sanitizes, validates, and authenticates login credentials using UniTrack's
 * flexible identifier model: Student ID (`CSC-24S-050`), Employee ID (`FAC-1001`),
 * or optional Email address.
 */
final class LoginRequest extends FormRequest
{
    use SanitizesInput;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $rawLogin = $this->sanitizePlainText($this->input('login'));

        if (is_string($rawLogin)) {
            $normalized = str_contains($rawLogin, '@')
                ? mb_strtolower(str_replace(' ', '', $rawLogin))
                : mb_strtoupper(str_replace(' ', '', $rawLogin));

            $this->merge(['login' => $normalized]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'login' => ['required', 'string', 'max:191'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Authenticate the submitted identifier and password, enforcing account active status.
     *
     * @throws ValidationException
     */
    public function authenticate(UserRepositoryInterface $userRepository): User
    {
        $this->ensureIsNotRateLimited();

        $identifier = (string) $this->validated('login');
        $password = (string) $this->validated('password');

        $user = $userRepository->findByLoginIdentifier($identifier);

        if ($user === null || ! Hash::check($password, (string) $user->password)) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'login' => trans('auth.failed'),
            ]);
        }

        if (! $user->is_active) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'login' => 'Your UniTrack account has been deactivated. Please contact an Administrator.',
            ]);
        }

        Auth::login($user, $this->boolean('remember'));
        $userRepository->recordLastLogin($user);

        RateLimiter::clear($this->throttleKey());

        return $user;
    }

    /**
     * Ensure the login identifier/IP pair has not tripped the lockout limit.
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
            'login' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Build the per-identifier + IP throttle key.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower((string) $this->input('login', '')) . '|' . $this->ip());
    }
}
