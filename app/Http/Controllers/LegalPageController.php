<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Shows the Privacy Policy and Terms of Use with a "Back" button to the page the user came from.
 *
 * The first non-legal page of this site the user arrived from is remembered in the session,
 * so switching between Privacy and Terms still leads back there. Links from other sites are ignored.
 */
class LegalPageController extends Controller
{
    private const SESSION_KEY = 'legal_back_url';

    public function privacy(Request $request): View
    {
        return $this->show($request, 'legal.privacy');
    }

    public function terms(Request $request): View
    {
        return $this->show($request, 'legal.terms');
    }

    /**
     * @param  view-string  $view
     */
    private function show(Request $request, string $view): View
    {
        $previous = (string) $request->headers->get('referer', '');

        if ($this->isOwnNonLegalPage($previous)) {
            $request->session()->put(self::SESSION_KEY, $previous);
        }

        $fallback = Auth::check() ? route('dashboard') : route('home');

        return view($view, [
            'backUrl' => $request->session()->get(self::SESSION_KEY, $fallback),
        ]);
    }

    private function isOwnNonLegalPage(string $url): bool
    {
        $home = rtrim(url('/'), '/');

        if ($url === '' || ($url !== $home && ! Str::startsWith($url, $home.'/'))) {
            return false; // empty, or another website
        }

        $path = '/'.ltrim((string) parse_url($url, PHP_URL_PATH), '/');

        return ! in_array($path, ['/privacy', '/terms'], true);
    }
}
