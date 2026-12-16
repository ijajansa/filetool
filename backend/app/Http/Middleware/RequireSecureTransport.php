<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireSecureTransport
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->isProduction() && ! $request->is('up')) {
            abort_unless($request->isSecure(), 426, 'HTTPS is required.');
        }

        $response = $next($request);
        if (app()->isProduction() && $request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $response;
    }
}
