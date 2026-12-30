<?php

declare(strict_types=1);

namespace App\Http\Responses;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Symfony\Component\HttpFoundation\Response;

class LoginResponse implements LoginResponseContract
{
    public function toResponse($request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $target = route($user->role->dashboardRoute());

        if ($request->wantsJson()) {
            return new JsonResponse(['redirect' => $target], 200);
        }

        // Hindari redirect silang ke halaman role lain dari url.intended
        $intended = $request->session()->pull('url.intended');
        $allowedPrefix = $user->isAdmin() ? '/admin' : '/penyewa';

        if (is_string($intended)) {
            $path = parse_url($intended, PHP_URL_PATH) ?: '';
            if (str_starts_with($path, $allowedPrefix)) {
                return redirect()->to($intended);
            }
        }

        return redirect()->to($target);
    }
}