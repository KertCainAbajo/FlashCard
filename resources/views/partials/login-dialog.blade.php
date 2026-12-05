{{--
    "Continue with Google" pop-up on the welcome page; the page behind it is blurred.
    Links with data-open-login open it. /login shows the welcome page with it already open,
    so sign-in errors and "please log in" redirects land here too (see routes/web.php).
--}}
<dialog
    data-login-dialog
    @if ($open ?? false) data-open-on-load @endif
    aria-labelledby="login-title"
    class="login-dialog m-auto outline-none w-[calc(100%-2rem)] max-w-md overflow-visible rounded-3xl border border-brand-500/15 bg-white p-0 text-zinc-600 shadow-[0_40px_120px_-30px_rgba(127,29,35,0.45)] backdrop:bg-[#fcf6f6]/40 backdrop:backdrop-blur-md"
>
    <div class="relative px-8 pt-10 pb-8 text-center outline-none sm:px-10" tabindex="-1" autofocus>
        <button
            type="button"
            data-close-login
            data-no-ripple
            class="absolute top-4 right-4 flex size-9 items-center justify-center rounded-full text-zinc-400 transition hover:bg-[#f9eeee] hover:text-brand-600 focus-visible:outline-2 focus-visible:outline-brand-500"
            aria-label="{{ __('Close') }}"
        >
            <flux:icon.x-mark variant="mini" />
        </button>

        <x-app-logo-icon class="mx-auto size-14" />

        <h2 id="login-title" class="mt-5 font-serif text-3xl font-medium tracking-tight text-zinc-900">{{ __('Welcome to ACADECARDS') }}</h2>
        <p class="mt-2 text-sm text-zinc-500">{{ __('Log in or create your free account with Google') }}</p>

        @if (session('error'))
            {{-- Same look as components/notice, light only (this pop-up is always light) --}}
            <div role="alert" data-test="login-error" class="mt-6 flex items-start gap-3 rounded-2xl border border-red-200 bg-red-50/70 px-4 py-3.5 text-start text-sm">
                <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-red-500/10 text-red-600" aria-hidden="true">
                    <flux:icon.exclamation-triangle variant="mini" class="size-4.5" />
                </span>
                <span class="self-center leading-relaxed text-zinc-600">
                    <span class="block font-semibold text-red-700">{{ __('Sign-in did not work') }}</span>
                    {{ session('error') }}
                </span>
            </div>
        @endif

        <a
            href="{{ route('auth.google') }}"
            data-ripple
            data-test="google-login"
            class="mt-7 flex w-full items-center justify-center gap-3 rounded-full border border-zinc-200 bg-white px-5 py-3.5 text-sm font-semibold text-zinc-800 shadow-sm transition hover:-translate-y-0.5 hover:border-brand-500/30 hover:shadow-md hover:shadow-brand-500/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500"
        >
            {{-- Google "G" logo --}}
            <svg class="size-5 shrink-0" viewBox="0 0 48 48" aria-hidden="true">
                <path fill="#FFC107" d="M43.6 20.5H42V20H24v8h11.3C33.7 32.7 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.3-.1-2.6-.4-3.5z"/>
                <path fill="#FF3D00" d="m6.3 14.7 6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"/>
                <path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-7.9l-6.5 5C9.5 39.6 16.2 44 24 44z"/>
                <path fill="#1976D2" d="M43.6 20.5H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C37 39.2 44 34 44 24c0-1.3-.1-2.6-.4-3.5z"/>
            </svg>
            {{ __('Continue with Google') }}
        </a>

        <p class="mt-5 text-sm leading-relaxed text-zinc-500">
            {{ __('New here? Your account is created the first time you continue with Google.') }}
        </p>

        <p class="mt-6 border-t border-brand-500/10 pt-5 text-xs leading-relaxed text-zinc-400" data-test="login-consent">
            {{ __('By continuing, you agree to our') }}
            <a href="{{ route('terms') }}" class="underline underline-offset-2 hover:text-brand-600">{{ __('Terms of Use') }}</a>
            {{ __('and') }}
            <a href="{{ route('privacy') }}" class="underline underline-offset-2 hover:text-brand-600">{{ __('Privacy Policy') }}</a>.
            {{ __('If you are under 18, ask a parent or guardian first.') }}
        </p>
    </div>
</dialog>

<script @nonce>
    // Open the pop-up from links with data-open-login (without JavaScript they simply go to /login).
    (() => {
        const dialog = document.querySelector('[data-login-dialog]');
        if (!dialog) return;

        const open = () => { if (!dialog.open) dialog.showModal(); };
        const close = () => dialog.close();

        document.addEventListener('click', (event) => {
            const trigger = event.target.closest('[data-open-login]');
            if (!trigger || event.metaKey || event.ctrlKey || event.shiftKey || event.button !== 0) return;
            event.preventDefault();
            open();
        });

        dialog.querySelector('[data-close-login]').addEventListener('click', close);

        // A click on the blurred background (outside the card) closes it.
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) close();
        });

        // Opened at /login: when closed, show the plain home address again.
        dialog.addEventListener('close', () => {
            if (window.location.pathname === '/login') history.replaceState(null, '', '/');
        });

        if ('openOnLoad' in dialog.dataset) open();
    })();
</script>
