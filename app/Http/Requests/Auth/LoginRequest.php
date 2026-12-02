<?php

namespace App\Http\Requests\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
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
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function messages(): array
    {
        return [
            'dni.required' => 'Ingresa tu DNI o usuario.',
            'dni.regex'    => 'Ingresa un DNI o usuario válido (mínimo 4 caracteres, sin símbolos raros).',
            'password.required' => 'Ingresa tu contraseña.',
        ];
    }

    public function rules(): array
    {
        return [
            'dni' => ['required', 'string', 'regex:/^[A-Za-z0-9 ._-]{4,50}$/'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $dni = $this->normalizedDni();

        if (! Auth::attempt(['dni' => $dni, 'password' => (string) $this->input('password')], $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'dni' => trans('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'dni' => trans('auth.throttle', [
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
        $dni = $this->normalizedDni();

        return Str::transliterate(Str::lower($dni).'|'.$this->ip());
    }

    private function normalizedDni(): string
    {
        $valor = trim((string) $this->input('dni'));

        // DNI: se ignoran separadores (espacios, puntos, guiones)
        if (preg_match('/^[\d\s.-]+$/', $valor) === 1) {
            return preg_replace('/\D+/', '', $valor) ?? '';
        }

        // Usuario alfanumerico: se normaliza a minusculas
        return Str::lower($valor);
    }
}
