<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOwner
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_if($request->user()?->isStaff(), 403, 'Ye kaam sirf owner kar sakta hai.');

        return $next($request);
    }
}