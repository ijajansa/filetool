<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class MonetizationAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(config('monetization.admin_visible'), 404);

        return $next($request);
    }
}
