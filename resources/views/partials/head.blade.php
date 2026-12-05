<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

{{-- Eye comfort settings (Settings → Appearance), applied before the page paints. See resources/js/app.js. --}}
<script @nonce>
    try {
        var c = JSON.parse(localStorage.getItem('acadecards.comfort') || '{}'), r = document.documentElement;
        if (c.warm) r.setAttribute('data-warm', '');
        if (c.calm) r.setAttribute('data-calm', '');
        if (c.text === 'large' || c.text === 'larger') r.setAttribute('data-text', c.text);
    } catch (e) {}
</script>

<title>
    {{ filled($title ?? null) ? $title.' - '.config('app.name', 'Laravel') : config('app.name', 'Laravel') }}
</title>

<link rel="icon" href="/favicon.ico" sizes="any">
<link rel="icon" href="/favicon-32x32.png" type="image/png" sizes="32x32">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">

@fonts

@vite(['resources/css/app.css', 'resources/js/app.js'])
@fluxAppearance(['nonce' => \Illuminate\Support\Facades\Vite::cspNonce()])
