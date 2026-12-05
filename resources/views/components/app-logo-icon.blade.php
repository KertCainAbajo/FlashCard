{{-- The ACADECARDS logo: a vector redraw of public/Flashcards.png, sharp at any size. Size it with classes, e.g. class="size-8".
     public/logo.png (512 px) and public/logo-4k.png (4096 px) are PNG copies for places that can't use SVG. --}}
<img src="{{ asset('logo.svg') }}" alt="" {{ $attributes->merge(['class' => 'object-contain']) }} />
