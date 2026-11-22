<?php

namespace App\Http\Middleware;

use App\Domains\Identity\Enums\UserStatus;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Suspended accounts lose access on their next request, not just their next sign-in. */
class EnsureActiveAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->status !== UserStatus::Active) {
            $user->currentAccessToken()?->delete();
            abort(403, 'This account is suspended.');
        }

        return $next($request);
    }
}
