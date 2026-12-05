<x-layouts::auth :title="__('Register')">
    <div class="flex flex-col gap-6">
        <x-auth-header :title="__('Create an account')" :description="__('Enter your details below to create your account')" />

        <!-- Session Status -->
        <x-auth-session-status class="text-center" :status="session('status')" />

        <form method="POST" action="{{ route('register.store') }}" class="flex flex-col gap-6">
            @csrf
            <!-- Name -->
            <flux:input
                name="name"
                :label="__('Name')"
                :value="old('name')"
                type="text"
                required
                autofocus
                autocomplete="name"
                :placeholder="__('Full name')"
            />

            <!-- Email Address -->
            <flux:input
                name="email"
                :label="__('Email address')"
                :value="old('email')"
                type="email"
                required
                autocomplete="email"
                placeholder="email@example.com"
            />

            <!-- Password -->
            <flux:input
                name="password"
                :label="__('Password')"
                type="password"
                required
                autocomplete="new-password"
                :placeholder="__('Password')"
                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                viewable
            />

            <!-- Confirm Password -->
            <flux:input
                name="password_confirmation"
                :label="__('Confirm password')"
                type="password"
                required
                autocomplete="new-password"
                :placeholder="__('Confirm password')"
                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                viewable
            />

            <!-- Consent (Terms of Use and Privacy Policy) -->
            <div>
                <div class="flex items-start gap-3">
                    <input
                        id="terms"
                        name="terms"
                        type="checkbox"
                        value="1"
                        required
                        @checked(old('terms'))
                        @if ($errors->has('terms')) aria-invalid="true" aria-describedby="terms-error" @endif
                        class="mt-0.5 size-4 shrink-0 rounded border-zinc-300 accent-[#c93277] dark:border-zinc-600"
                        data-test="terms-checkbox"
                    />
                    <label for="terms" class="text-sm leading-snug text-zinc-600 dark:text-zinc-300">
                        {{ __('I agree to the') }}
                        <flux:link :href="route('terms')" target="_blank">{{ __('Terms of Use') }}</flux:link>
                        {{ __('and the') }}
                        <flux:link :href="route('privacy')" target="_blank">{{ __('Privacy Policy') }}</flux:link>{{ __(', including how my data is processed.') }}
                    </label>
                </div>
                @error('terms')
                    <p id="terms-error" class="mt-2 text-sm font-medium text-red-500 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center justify-end">
                <flux:button type="submit" variant="primary" class="w-full" data-test="register-user-button">
                    {{ __('Create account') }}
                </flux:button>
            </div>
        </form>

        <div class="space-x-1 rtl:space-x-reverse text-center text-sm text-zinc-600 dark:text-zinc-400">
            <span>{{ __('Already have an account?') }}</span>
            <flux:link :href="route('login')" wire:navigate>{{ __('Log in') }}</flux:link>
        </div>

        @include('partials.legal-links')
    </div>
</x-layouts::auth>
