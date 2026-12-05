<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Baseline security headers for every web response.
 *
 * - X-Frame-Options: other sites cannot show ACADECARDS inside a frame (clickjacking).
 *   SAMEORIGIN still allows our own PDF preview frame on the AI generator page.
 * - X-Content-Type-Options: browsers must not guess file types (uploaded files stay inert).
 * - Referrer-Policy: other sites only see our domain, never full URLs, when a user follows a link.
 * - Permissions-Policy: the app never needs the camera, microphone, location or payment APIs.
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
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        foreach (self::HEADERS as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        return $response;
    }
}
