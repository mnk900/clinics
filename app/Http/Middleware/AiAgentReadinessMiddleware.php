<?php

namespace App\Http\Middleware;

use App\Services\PublicMarkdownService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AiAgentReadinessMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->method(), ['GET', 'HEAD'], true)) {
            return $next($request);
        }

        $path = trim($request->path(), '/');

        // Never intercept or advertise public AI headers on private, staff, tokenized, or API endpoints
        if ($this->isExcludedPath($path)) {
            return $next($request);
        }

        // 1. Accept: text/markdown Content Negotiation (maintains normal HTML for browsers)
        if ($this->prefersMarkdown($request) && PublicMarkdownService::supportsPath($path)) {
            $markdown = PublicMarkdownService::renderForPath($path);
            if ($markdown !== null) {
                $response = response($markdown, 200, [
                    'Content-Type' => 'text/markdown; charset=utf-8',
                    'Vary' => 'Accept',
                    'X-Markdown-Representation' => 'true',
                ]);
                $this->attachLinkHeaders($response, $path, true);

                return $response;
            }
        }

        /** @var Response $response */
        $response = $next($request);

        // 2. Attach RFC 8288 Link Headers & Vary: Accept on successful public HTML responses
        if ($response->getStatusCode() >= 200 && $response->getStatusCode() < 300) {
            $contentType = strtolower((string) $response->headers->get('Content-Type', ''));
            if (str_contains($contentType, 'text/html') || str_contains($contentType, 'text/markdown')) {
                $supportsMd = PublicMarkdownService::supportsPath($path);
                if ($supportsMd) {
                    $existingVary = (string) $response->headers->get('Vary', '');
                    if (! str_contains(strtolower($existingVary), 'accept')) {
                        $response->headers->set('Vary', $existingVary ? ($existingVary . ', Accept') : 'Accept');
                    }
                }
                $this->attachLinkHeaders($response, $path, $supportsMd);
            }
        }

        return $response;
    }

    private function isExcludedPath(string $path): bool
    {
        foreach ([
            'admin', 'scanner', 'login', 'logout', 'api', 'design-preview',
            '.well-known', 'sitemap.xml', 'robots.txt', 'llms.txt', 'llms-full.txt',
            'international/quote', 'international/confirmation', 'international/records',
            'camps/pass',
        ] as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix . '/')) {
                return true;
            }
        }

        if (str_ends_with($path, '.md') || str_ends_with($path, '/ics')) {
            return true;
        }

        return false;
    }

    private function prefersMarkdown(Request $request): bool
    {
        $accept = strtolower((string) $request->header('Accept', ''));
        if ($accept === '' || (! str_contains($accept, 'text/markdown') && ! str_contains($accept, 'text/x-markdown'))) {
            return false;
        }

        $mdQ = null;
        $htmlQ = null;

        foreach (explode(',', $accept) as $part) {
            $segments = array_map('trim', explode(';', trim($part)));
            $mime = $segments[0] ?? '';
            $q = 1.0;
            foreach (array_slice($segments, 1) as $param) {
                if (str_starts_with($param, 'q=')) {
                    $q = (float) substr($param, 2);
                }
            }

            if ($mime === 'text/markdown' || $mime === 'text/x-markdown') {
                $mdQ = $mdQ === null ? $q : max($mdQ, $q);
            } elseif ($mime === 'text/html') {
                $htmlQ = $htmlQ === null ? $q : max($htmlQ, $q);
            }
        }

        if ($mdQ === null || $mdQ <= 0.0) {
            return false;
        }

        return $htmlQ === null || $mdQ >= $htmlQ;
    }

    private function attachLinkHeaders(Response $response, string $path, bool $includeMarkdownAlternate): void
    {
        $links = [
            '<' . url('/llms.txt') . '>; rel="describedby"; type="text/plain"',
            '<' . url('/llms-full.txt') . '>; rel="describedby"; type="text/plain"',
            '<' . url('/sitemap.xml') . '>; rel="sitemap"; type="application/xml"',
            '<' . url('/.well-known/mcp/server-card.json') . '>; rel="service-desc"; type="application/json"',
        ];

        if ($includeMarkdownAlternate) {
            $mdUrl = $path === '' ? url('/index.md') : url('/' . $path . '.md');
            array_unshift($links, '<' . $mdUrl . '>; rel="alternate"; type="text/markdown"');
        }

        $response->headers->set('Link', implode(', ', $links));
    }
}
