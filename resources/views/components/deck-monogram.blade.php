{{--
    A reviewer's monogram: its first letter on a soft gradient. The colour is picked from the
    reviewer's id, so it stays the same everywhere (My Reviewers, the reviewer page...).
    Without a reviewer (the "New Reviewer" preview) it uses the first colour and shows the slot.
--}}
@props(['deck' => null])

@php
    $tones = [
        'from-brand-400 to-brand-600',
        'from-brand-500 to-brand-800',
        'from-red-700 to-brand-800',
        'from-brand-300 to-brand-500',
        'from-brand-600 to-brand-900',
    ];
@endphp

<span aria-hidden="true" {{ $attributes->class('flex shrink-0 items-center justify-center bg-linear-to-br font-serif font-medium text-white shadow-md '.$tones[($deck?->id ?? 0) % count($tones)]) }}>
    @if ($slot->isNotEmpty())
        {{ $slot }}
    @elseif ($deck)
        {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($deck->title, 0, 1)) }}
    @endif
</span>
