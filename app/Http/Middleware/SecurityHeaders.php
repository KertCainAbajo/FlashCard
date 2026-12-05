<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Security headers for every web response.
 *
 * - Content-Security-Policy (HTML pages): scripts only from this site, plus inline scripts that
 *   carry the page's nonce (see @nonce). Injected <script> tags and onclick="" handlers are blocked,
 *   and pages cannot send data to other sites (connect-src, form-action, img-src).
 *   'unsafe-eval' is needed by Alpine/Livewire, which evaluate x-on / wire: expressions.
 *   The nonce is kept for the whole session: wire:navigate swaps pages without reloading, so
 *   later pages must carry the same nonce as the first. It is never shown in the DOM to scripts.
 *   Skipped while the Vite dev server runs (its [::1] address cannot be written in a CSP).
 * - Strict-Transport-Security (https only): browsers use https for this site from then on.
 * - X-Frame-Options / frame-ancestors: other sites cannot show ACADECARDS inside a frame
 *   (clickjacking). SAMEORIGIN still allows our own PDF preview frame on the AI generator page.
 * - X-Content-Type-Options: browsers must not guess file types (uploaded files stay inert).
 * - Referrer-Policy: other sites only see our domain, never full URLs, when a user follows a link.
 * - Permissions-Policy: the app never needs the camera, microphone, location or payment APIs.
 * - Cross-Origin-Opener-Policy: a page from another site that opened ours cannot reach into it.
 *
 * Headers a controller already set (for example the upload preview's own CSP) are left as they are.
 */
class SecurityHeaders
{
    /** @var array<string, string> */
    private const HEADERS = [
        'X-Frame-Options' => 'SAMEORIGIN',
        'X-Content-Type-Options' => 'nosniff',
        'Referrer-Policy' => 'strict-origin-when-cross-origin',
        'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=(), usb=()',
        'Cross-Origin-Opener-Policy' => 'same-origin',
        'X-Permitted-Cross-Domain-Policies' => 'none',
    ];

    private const NONCE_SESSION_KEY = '_csp_nonce';

    public function handle(Request $request, Closure $next): Response
    {
        $nonce = $this->nonce($request);
        Vite::useCspNonce($nonce); // also used by @vite, Livewire's scripts and @nonce

        $response = $next($request);

        foreach (self::HEADERS as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        if ($request->isSecure() && ! $response->headers->has('Strict-Transport-Security')) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        if ($this->isHtml($response) && ! $response->headers->has('Content-Security-Policy') && ! Vite::isRunningHot()) {
            $response->headers->set('Content-Security-Policy', $this->policy($nonce, $request->isSecure()));
        }

        if (! headers_sent()) {
            header_remove('X-Powered-By'); // don't tell visitors which PHP version runs the site
        }

        return $response;
    }

    /**
     * nonce="..." for an inline <script> on this page, or nothing outside a web request.
     */
    public static function nonceAttribute(): string
    {
        $nonce = Vite::cspNonce();

        return $nonce ? 'nonce="'.e($nonce).'"' : '';
    }

    public static function policy(string $nonce, bool $secure = false): string
    {
        $directives = [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}' 'unsafe-eval'",
            "style-src 'self' 'unsafe-inline'",
            "img-src 'self' data: blob:",
            "font-src 'self' data:",
            "connect-src 'self'",
            "media-src 'self'",
            "frame-src 'self'",
            "worker-src 'self' blob:",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'self'",
        ];

        if ($secure) {
            $directives[] = 'upgrade-insecure-requests';
        }

        return implode('; ', $directives);
    }

    private function nonce(Request $request): string
    {
        if (! $request->hasSession()) {
            return bin2hex(random_bytes(16));
        }

        $session = $request->session();
        $nonce = $session->get(self::NONCE_SESSION_KEY);

        if (! is_string($nonce) || strlen($nonce) !== 32) {
            $nonce = bin2hex(random_bytes(16));
            $session->put(self::NONCE_SESSION_KEY, $nonce);
        }

        return $nonce;
    }

    private function isHtml(Response $response): bool
    {
        $type = (string) $response->headers->get('Content-Type', 'text/html');

        return str_starts_with(strtolower($type), 'text/html');
    }
}
