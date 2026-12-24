<?php

namespace App\Http\Middleware;

use App\Domain\Governance\DataClassification;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeadersMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        $response->headers->remove('X-Powered-By');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(self), microphone=(), geolocation=()');
        $response->headers->set('X-Permitted-Cross-Domain-Policies', 'none');
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin');

        // Content Security Policy protecting against XSS and framing while permitting required UI CDNs & privacy-safe GA4
        if (! $response->headers->has('Content-Security-Policy')) {
            $response->headers->set('Content-Security-Policy', implode('; ', [
                "default-src 'self' https:",
                "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.tailwindcss.com https://cdn.jsdelivr.net https://unpkg.com https://www.googletagmanager.com",
                "connect-src 'self' https://www.google-analytics.com https://region1.google-analytics.com https://www.googletagmanager.com",
                "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",
                "font-src 'self' https://fonts.gstatic.com data:",
                "img-src 'self' data: blob: https:",
                "frame-src 'self' https://www.google.com https://maps.google.com",
                "object-src 'none'",
                "base-uri 'self'",
                "frame-ancestors 'self'",
            ]));
        }

        // Strict AI training & indexing prohibition + no-store caching on all private/clinical/auth routes
        $path = trim($request->path(), '/');
        if ($this->isPrivateOrClinicalPath($path)) {
            $response->headers->set('X-Robots-Tag', DataClassification::AI_POLICY['private_robots_header']);
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, private');
            $response->headers->set('Pragma', 'no-cache');
        }

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains; preload');
        }

        return $response;
    }

    private function isPrivateOrClinicalPath(string $path): bool
    {
        foreach ([
            'admin',
            'scanner',
            'login',
            'forgot-password',
            'reset-password',
            'international/quote',
            'international/confirmation',
            'international/records',
            'camps/pass',
        ] as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix . '/')) {
                return true;
            }
        }

        return false;
    }
}
