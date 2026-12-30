<?php

declare(strict_types=1);

namespace App\Providers;

use App\Http\Responses\LoginResponse as KosLoginResponse;
use App\Models\User;
use App\Support\PhoneNormalizer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Laravel\Fortify\Contracts\LoginResponse;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(LoginResponse::class, KosLoginResponse::class);
    }

    public function boot(): void
    {
        Fortify::loginView(fn (Request $request) => Inertia::render('auth/login', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::confirmPasswordView(fn () => Inertia::render('auth/confirm-password'));

        Fortify::twoFactorChallengeView(fn () => Inertia::render('auth/two-factor-challenge'));

        // Autentikasi menggunakan Nomor WA (berbagai format dinormalisasi ke 628xxx)
        Fortify::authenticateUsing(function (Request $request): ?User {
            $rawPhone = (string) $request->input(Fortify::username(), '');
            $normalizedPhone = PhoneNormalizer::normalize($rawPhone);

            if ($normalizedPhone === '') {
                return null;
            }

            $user = User::query()->where('phone', $normalizedPhone)->first();

            if (! $user || ! Hash::check((string) $request->input('password'), $user->password)) {
                return null;
            }

            if (! $user->is_active) {
                throw ValidationException::withMessages([
                    Fortify::username() => 'Akun Anda sedang dinonaktifkan. Silakan hubungi pemilik kos.',
                ]);
            }

            return $user;
        });

        RateLimiter::for('login', function (Request $request): Limit {
            $normalizedPhone = PhoneNormalizer::normalize((string) $request->input(Fortify::username(), ''));
            $throttleKey = $normalizedPhone.'|'.$request->ip();

            return Limit::perMinute(5)->by($throttleKey);
        });

        RateLimiter::for('two-factor', function (Request $request): Limit {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });
    }
}