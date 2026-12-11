<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin-allow-popups');
        $response->headers->set('X-Permitted-Cross-Domain-Policies', 'none');
        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }
        $assetUrl = (string) config('app.asset_url', '');
        $assetOrigin = '';
        if ($assetUrl !== '') {
            $assetParts = parse_url($assetUrl);
            if (is_array($assetParts) && isset($assetParts['scheme'], $assetParts['host'])
                && in_array($assetParts['scheme'], ['https', 'http'], true)) {
                $assetOrigin = $assetParts['scheme'].'://'.$assetParts['host'].(isset($assetParts['port']) ? ':'.$assetParts['port'] : '');
            }
        }
        $assetSource = $assetOrigin !== '' ? ' '.$assetOrigin : '';
        $csp = "default-src 'self'; base-uri 'self'; object-src 'none'; frame-ancestors 'none'; form-action 'self'; img-src 'self' data: blob: https:".$assetSource."; font-src 'self' data: https://fonts.gstatic.com".$assetSource."; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com".$assetSource."; script-src 'self'".$assetSource."; connect-src 'self'";
        if ($request->isSecure()) $csp .= '; upgrade-insecure-requests';
        $response->headers->set('Content-Security-Policy', $csp);
        $response->headers->set('Cache-Control', 'private, no-store');
        return $response;
    }
}
