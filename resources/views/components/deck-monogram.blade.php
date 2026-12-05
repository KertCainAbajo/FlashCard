{{--
    A reviewer's monogram: its first letter on a soft gradient. The colour is picked from the
    reviewer's id, so it stays the same everywhere (My Reviewers, the reviewer page...).
    Without a reviewer (the "New Reviewer" preview) it uses the first colour and shows the slot.
--}}
@props(['deck' => null])

@php
    $tones = [
        'from-brand-400 to-brand-600',
        'from-rose-400 to-rose-600',
        'from-fuchsia-400 to-fuchsia-600',
        'from-pink-300 to-brand-500',
        'from-violet-400 to-fuchsia-600',
    ];
@endphp

<span aria-hidden="true" {{ $attributes->class('flex shrink-0 items-center justify-center bg-linear-to-br font-serif font-medium text-white shadow-md '.$tones[($deck?->id ?? 0) % count($tones)]) }}>
    @if ($slot->isNotEmpty())
        {{ $slot }}
    @elseif ($deck)
        {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($deck->title, 0, 1)) }}
    @endif
</span>
