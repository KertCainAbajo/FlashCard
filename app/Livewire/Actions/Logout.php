<?php

namespace App\Livewire\Actions;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Livewire\Features\SupportRedirects\Redirector;

class Logout
{
    /**
     * Log the user out of this device only.
     *
     * Users stay signed in until they log out (the "remember me" cookie set at sign-in).
     * Like Facebook, logging out on one device keeps their other devices signed in:
     * logout() would reset the remember token and sign every device out.
     */
    public function __invoke(): Redirector|RedirectResponse
    {
        Auth::guard('web')->logoutCurrentDevice();

        Session::invalidate();
        Session::regenerateToken();

        return redirect('/');
    }
}
