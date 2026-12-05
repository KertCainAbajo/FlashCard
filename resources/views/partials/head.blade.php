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

{{-- First visit on this device: start in light mode instead of following the device's dark setting.
     Runs once (marked by acadecards.theme-default), so a later choice of Dark or System in
     Settings → Appearance is kept. Must run before @fluxAppearance, which reads flux.appearance. --}}
<script @nonce>
    try {
        if (!localStorage.getItem('acadecards.theme-default')) {
            if (!localStorage.getItem('flux.appearance')) localStorage.setItem('flux.appearance', 'light');
            localStorage.setItem('acadecards.theme-default', '1');
        }
    } catch (e) {}
</script>

@vite(['resources/css/app.css', 'resources/js/app.js'])
@fluxAppearance(['nonce' => \Illuminate\Support\Facades\Vite::cspNonce()])
