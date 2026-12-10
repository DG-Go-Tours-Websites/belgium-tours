<?php

namespace App\Http\Middleware;

use App\Services\Security\LoginGuard;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Keeps blocked addresses (our own block list, and the shared threat network) away from the sign-in screens. */
class BlockAttackers
{
    public function __construct(private LoginGuard $guard) {}

    public function handle(Request $request, Closure $next): Response
    {
        $reason = $this->guard->blockReason((string) $request->ip(), $request->isMethod('post'));
        if ($reason !== null) {
            return $request->expectsJson()
                ? response()->json(['message' => $reason], 429)
                : response()->view('admin.blocked', ['reason' => $reason], 429);
        }

        return $next($request);
    }
}
