<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        Vite::useCspNonce();
        if (app()->isProduction() && ! $request->isSecure()) {
            return $this->apply(redirect()->away(rtrim(config('app.url'), '/').$request->getRequestUri(), 308));
        }

        return $this->apply($next($request));
    }

    public function apply(Response $response): Response
    {
        $nonce = Vite::cspNonce() ?? Vite::useCspNonce();
        $response->headers->set('Content-Security-Policy', "default-src 'none'; script-src 'nonce-{$nonce}' 'self'; style-src 'self' 'nonce-{$nonce}'; img-src 'self'; font-src 'self'; connect-src 'self'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'; object-src 'none'");
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->headers->set('Cache-Control', 'private, no-store');
        if (app()->isProduction()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $response;
    }
}
