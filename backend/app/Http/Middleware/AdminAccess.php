<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->hasAnyRole([
            'Super Admin',
            'Admin',
            'Staff',
            'Support',
            'Finance Manager',
        ])) {
            abort(403, 'Unauthorized access.');
        }

        return $next($request);
    }
}
