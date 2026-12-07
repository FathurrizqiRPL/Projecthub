<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureEmailIsVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (
            $user
            && (! $user->email || ! $user->email_verified_at)
        ) {
            return redirect()->route('email.setup');
        }

        return $next($request);
    }
}
