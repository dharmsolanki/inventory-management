<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->hasAccess()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Aapka account active nahi hai.'], 403);
            }

            return redirect()->route('account.pending');
        }

        return $next($request);
    }
}