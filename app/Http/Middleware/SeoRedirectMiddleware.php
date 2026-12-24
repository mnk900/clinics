<?php

namespace App\Http\Middleware;

use App\Models\SeoRedirect;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class SeoRedirectMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->method(), ['GET', 'HEAD'], true)) {
            return $next($request);
        }

        $path = SeoRedirect::normalizePath($request->getPathInfo());

        // Never intercept protected, auth, API, or well-known paths
        foreach (['/admin', '/scanner', '/login', '/logout', '/api', '/.well-known'] as $excluded) {
            if ($path === $excluded || str_starts_with($path, $excluded . '/')) {
                return $next($request);
            }
        }

        try {
            if (! Schema::hasTable('seo_redirects')) {
                return $next($request);
            }
            $map = SeoRedirect::activeMap();
        } catch (\Throwable) {
            return $next($request);
        }

        if (isset($map[$path])) {
            $rule = $map[$path];
            $target = $rule['target_url'];

            // Guard against open redirect or infinite self-redirect loops
            if (str_starts_with($target, '/') && ! str_starts_with($target, '//')) {
                if (SeoRedirect::normalizePath($target) === $path) {
                    return $next($request);
                }
            } elseif (! filter_var($target, FILTER_VALIDATE_URL)) {
                return $next($request);
            }

            try {
                DB::table('seo_redirects')->where('id', $rule['id'])->update([
                    'hit_count' => DB::raw('hit_count + 1'),
                    'last_hit_at' => now(),
                ]);
            } catch (\Throwable) {
                // Non-blocking telemetry increment
            }

            return redirect()->to($target, $rule['status_code']);
        }

        return $next($request);
    }
}
