{{-- Contact details for the legal pages, from APP_OPERATOR and APP_CONTACT_EMAIL in .env --}}
<p>
    {{ __('ACADECARDS is operated by :operator.', ['operator' => config('app.operator')]) }}
    @if (filled(config('app.contact_email')))
        {{ __('For questions or requests about your data or these terms, email') }}
        <a href="mailto:{{ config('app.contact_email') }}">{{ config('app.contact_email') }}</a>.
    @else
        {{ __('For questions or requests about your data or these terms, contact the site administrator.') }}
    @endif
</p>
