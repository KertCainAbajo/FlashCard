{{-- Links to the Privacy Policy and Terms of Use, shown under the login and sign-up forms. --}}
<p class="text-center text-xs text-zinc-500 dark:text-zinc-400">
    <a href="{{ route('privacy') }}" class="hover:underline">{{ __('Privacy Policy') }}</a>
    <span class="mx-1.5" aria-hidden="true">&middot;</span>
    <a href="{{ route('terms') }}" class="hover:underline">{{ __('Terms of Use') }}</a>
</p>
