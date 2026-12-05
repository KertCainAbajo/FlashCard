{{-- Terms of Use. Written for this app: a free flashcard service with user content and an optional AI generator. --}}
<x-layouts::legal :title="__('Terms of Use')" :heading="__('Terms of Use')" :back-url="$backUrl ?? null">
    <p>
        {{ __('These terms apply when you use ACADECARDS. By continuing with Google to create or use an account, you agree to them and to our') }}
        <a href="{{ route('privacy') }}">{{ __('Privacy Policy') }}</a>.
        {{ __('If you do not agree, please do not use the app.') }}
    </p>

    <h2>{{ __('1. The service') }}</h2>
    <p>{{ __('ACADECARDS lets you create reviewers (sets of flashcards), study them with spaced repetition, and optionally generate cards from your own files with AI. The service is currently free. We may add, change or remove features, and we will give notice in the app before anything that affects your saved reviewers.') }}</p>

    <h2>{{ __('2. Your account') }}</h2>
    <ul>
        <li>{{ __('You log in with your Google account. Keep it secure; you are responsible for activity on your ACADECARDS account.') }}</li>
        <li>{{ __('If you are under 18, you need permission from a parent or guardian to use ACADECARDS.') }}</li>
        <li>{{ __('You can delete your account at any time in Settings. This permanently deletes your reviewers and study history.') }}</li>
    </ul>

    <h2>{{ __('3. Your content') }}</h2>
    <ul>
        <li>{{ __('You own the reviewers and cards you create. You allow us to store and process them only to provide the service to you.') }}</li>
        <li>{{ __('Only add or upload material you have the right to use, such as your own notes or materials your school allows you to use for study. Do not upload copyrighted books or other people\'s work without permission.') }}</li>
        <li>{{ __('Do not upload private or sensitive personal information about yourself or others (for example ID numbers, health records or grades of other students).') }}</li>
    </ul>

    <h2>{{ __('4. AI-generated cards') }}</h2>
    <ul>
        <li>{{ __('When you use the AI generator, your files are sent to Google\'s Gemini AI, as explained in the Privacy Policy.') }}</li>
        <li>{{ __('AI can make mistakes. Generated cards may be incomplete or wrong, so check every card against your source material before you rely on it. You can edit or remove cards before saving them.') }}</li>
        <li>{{ __('The generator may be unavailable when Google\'s service is busy or limited.') }}</li>
    </ul>

    <h2>{{ __('5. Acceptable use') }}</h2>
    <p>{{ __('Do not use ACADECARDS to break the law or your school\'s rules on academic honesty, to upload harmful, hateful or illegal content, to try to access other users\' data, or to overload, scan or attack the service. We may suspend accounts that do.') }}</p>

    <h2>{{ __('6. No guarantees') }}</h2>
    <p>{{ __('ACADECARDS is a study aid. We work to keep it available and your data safe, but the service is provided “as is”, without a guarantee that it will always be available or error-free, and without a guarantee of any exam result. Keep your own copy of anything you cannot afford to lose. To the extent the law allows, we are not liable for indirect losses arising from your use of the service.') }}</p>

    <h2>{{ __('7. Changes to these terms') }}</h2>
    <p>{{ __('We may update these terms. We will change the date at the top and announce significant changes in the app. If you keep using ACADECARDS after a change, the new terms apply.') }}</p>

    <h2>{{ __('8. Governing law') }}</h2>
    <p>{{ __('These terms are governed by the laws of the Republic of the Philippines.') }}</p>

    <h2>{{ __('9. Contact') }}</h2>
    @include('legal.partials.contact')
</x-layouts::legal>
