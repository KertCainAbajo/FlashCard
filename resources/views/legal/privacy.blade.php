{{-- Privacy Policy. Describes only what this app actually collects and uses; update it when the app changes. --}}
@php
    $operator = config('app.operator');
    $email = config('app.contact_email');
@endphp

<x-layouts::legal :title="__('Privacy Policy')" :heading="__('Privacy Policy')" :back-url="$backUrl ?? null">
    <p>
        {{ __(':operator runs ACADECARDS, a flashcard study app. This policy explains what personal information we collect, why, who we share it with and the rights you have under the Data Privacy Act of 2012 (Republic Act No. 10173).', ['operator' => $operator]) }}
    </p>

    <h2>{{ __('1. Information we collect') }}</h2>
    <ul>
        <li><strong>{{ __('Account details') }}:</strong> {{ __('when you continue with Google, Google gives us your name, email address and Google account ID. We do not receive or store your Google password, and we do not ask for access to your Gmail, Drive or contacts.') }}</li>
        <li><strong>{{ __('Your study content') }}:</strong> {{ __('the reviewers and flashcards you create, including items in the Trash.') }}</li>
        <li><strong>{{ __('Study history') }}:</strong> {{ __('each time you answer a card we record whether you got it right or wrong and when, so we can schedule your next review.') }}</li>
        <li><strong>{{ __('Files for the AI generator') }}:</strong> {{ __('PDFs, Word files, text files and photos you upload to create cards. They are kept only until the cards are generated (see section 4).') }}</li>
        <li><strong>{{ __('Technical data') }}:</strong> {{ __('your IP address and browser type, stored with your login session and used to limit repeated sign-in attempts and keep your account secure.') }}</li>
    </ul>
    <p>{{ __('We do not use analytics, advertising or tracking tools, and we do not sell your information.') }}</p>

    <h2>{{ __('2. Why we use it') }}</h2>
    <ul>
        <li>{{ __('To create and secure your account and let you log in.') }}</li>
        <li>{{ __('To store your reviewers and schedule your reviews (spaced repetition).') }}</li>
        <li>{{ __('To turn files you upload into flashcards when you use the AI generator.') }}</li>
        <li>{{ __('To show your name in the app and identify your account by your email address.') }}</li>
        <li>{{ __('To prevent abuse, such as repeated sign-in attempts.') }}</li>
    </ul>
    <p>{{ __('We process this information because it is needed to provide the service you signed up for, and with your consent, which you give when you first continue with Google.') }}</p>

    <h2>{{ __('3. Who we share it with') }}</h2>
    <ul>
        <li><strong>{{ __('Google (sign-in)') }}:</strong> {{ __('you log in with your Google account. Google tells us who you are, and Google knows that you use ACADECARDS. Google\'s own privacy policy applies to your Google account.') }}</li>
        <li><strong>{{ __('Google (Gemini AI)') }}:</strong> {{ __('only when you use the AI generator, the files you upload are sent to Google\'s Gemini API to create the cards. Google may process this data outside the Philippines. On Google\'s free tier, Google may use the content to improve its products, and it may be read by human reviewers. Do not upload private or sensitive documents.') }}</li>
        <li><strong>{{ __('Hosting and email providers') }}:</strong> {{ __('companies that host the app and its database store or handle data on our behalf and only as needed to run the service.') }}</li>
        <li><strong>{{ __('Authorities') }}:</strong> {{ __('if required by law or a valid legal order.') }}</li>
    </ul>
    <p>{{ __('Your reviewers are private. Other users cannot see them.') }}</p>

    <h2>{{ __('4. How long we keep it') }}</h2>
    <ul>
        <li>{{ __('Uploaded files are deleted from our server right after your cards are generated. Files you upload but never generate from are deleted automatically within about a day.') }}</li>
        <li>{{ __('Items you delete go to the Trash, where they stay until you restore them or delete them permanently.') }}</li>
        <li>{{ __('Everything else is kept while your account exists. When you delete your account (Settings, then Delete account), your profile, reviewers, cards, Trash and study history are permanently deleted.') }}</li>
    </ul>

    <h2 id="cookies">{{ __('5. Cookies and local storage') }}</h2>
    <p>{{ __('We only use cookies that are strictly necessary for the app to work. We use no advertising or analytics cookies, so there is nothing to opt out of.') }}</p>
    <div class="overflow-x-auto">
        <table>
            <thead>
                <tr><th>{{ __('Name') }}</th><th>{{ __('Purpose') }}</th><th>{{ __('Duration') }}</th></tr>
            </thead>
            <tbody>
                <tr><td><code>{{ config('session.cookie') }}</code></td><td>{{ __('Keeps you logged in as you move between pages.') }}</td><td>{{ __(':minutes minutes of inactivity', ['minutes' => config('session.lifetime')]) }}</td></tr>
                <tr><td><code>XSRF-TOKEN</code></td><td>{{ __('Protects your forms against cross-site request forgery.') }}</td><td>{{ __('Same as the session') }}</td></tr>
                <tr><td><code>remember_web_…</code></td><td>{{ __('Keeps you logged in on this device after you continue with Google.') }}</td><td>{{ __('Up to 400 days, or until you log out') }}</td></tr>
            </tbody>
        </table>
    </div>
    <p>{{ __('Your light or dark display preference is saved in your browser\'s local storage, not sent to us. Our fonts are served from our own site, so no third-party font service sees your visit.') }}</p>

    <h2>{{ __('6. How we protect it') }}</h2>
    <p>{{ __('We never store passwords: you sign in through Google, where you can turn on two-step verification. Connections are encrypted (HTTPS) in production, each user can only access their own reviewers, and uploaded files are removed as soon as they are no longer needed. No system is perfectly secure; if a breach affects your personal information, we will notify you and the National Privacy Commission as the law requires.') }}</p>

    <h2>{{ __('7. Your rights') }}</h2>
    <p>{{ __('Under the Data Privacy Act you have the right to be informed, to access your data, to correct it, to object to its processing, to have it erased or blocked, to get a copy of it (data portability), to be compensated for damages, and to file a complaint. You can view and edit your profile and all your reviewers in the app, and delete your account at any time. For anything else, contact us below. If you are not satisfied with our answer, you can file a complaint with the National Privacy Commission (privacy.gov.ph).') }}</p>

    <h2>{{ __('8. Children') }}</h2>
    <p>{{ __('If you are under 18, please use ACADECARDS with the permission of a parent or guardian.') }}</p>

    <h2>{{ __('9. Changes to this policy') }}</h2>
    <p>{{ __('If we change how we handle your information, we will update this page and the date at the top. Significant changes will be announced in the app.') }}</p>

    <h2>{{ __('10. Contact us') }}</h2>
    @include('legal.partials.contact')
</x-layouts::legal>
