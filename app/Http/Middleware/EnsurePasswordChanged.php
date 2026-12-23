<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Mot de passe provisoire : tant qu'il n'est pas changé, seule la page de changement est accessible. */
class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user?->must_change_password && ! $request->routeIs('password.first', 'password.first.update', 'logout')) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Changez d\'abord votre mot de passe provisoire.'], 403)
                : redirect()->route('password.first');
        }

        return $next($request);
    }
}
