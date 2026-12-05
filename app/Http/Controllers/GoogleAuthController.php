<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;
use Throwable;

/**
 * "Continue with Google": the only way to sign in.
 *
 * The first sign-in creates the account; later sign-ins find it by the Google account id.
 * An account made before Google sign-in (same email address) is linked on first use.
 */
class GoogleAuthController extends Controller
{
    public function redirect(Request $request): SymfonyRedirect
    {
        if (! $this->isConfigured()) {
            return redirect()->route('login')->with('error', __('Google sign-in is not set up yet. Please try again later.'));
        }

        // Google sends the user back to APP_URL. If the site was opened at another address
        // (e.g. 127.0.0.1 instead of localhost), the browser keeps separate cookies for each,
        // so the sign-in check would fail. Start from the APP_URL address instead.
        $appRoot = rtrim((string) config('app.url'), '/');

        if ($appRoot !== '' && $request->getSchemeAndHttpHost() !== $appRoot) {
            return redirect()->away($appRoot.'/'.ltrim(route('auth.google', absolute: false), '/'));
        }

        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        if (! $this->isConfigured() || $request->filled('error')) {
            // Not set up, or the user pressed "Cancel" on Google's page.
            return $this->failed(__('Google sign-in was cancelled. Please try again.'));
        }

        try {
            /** @var GoogleUser $google */
            $google = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            report($e);

            return $this->failed(__('We could not sign you in with Google. Please try again.'));
        }

        $email = Str::lower((string) $google->getEmail());

        if ($email === '' || ($google->getRaw()['email_verified'] ?? false) !== true) {
            return $this->failed(__('Your Google account needs a verified email address.'));
        }

        $user = User::where('google_id', $google->getId())->first()
            ?? User::where('email', $email)->first();

        if ($user !== null && $user->google_id !== null && $user->google_id !== (string) $google->getId()) {
            // The email belongs to an account already linked to a different Google account.
            return $this->failed(__('This email address is linked to a different Google account.'));
        }

        // First sign-in: create the account (the name can be changed later in Settings).
        $user ??= new User([
            'email' => $email,
            'name' => Str::limit($google->getName() ?: Str::before($email, '@'), 255, ''),
        ]);

        $user->forceFill([
            'google_id' => (string) $google->getId(),
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }

    private function isConfigured(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    private function failed(string $message): RedirectResponse
    {
        return redirect()->route('login')->with('error', $message);
    }
}
