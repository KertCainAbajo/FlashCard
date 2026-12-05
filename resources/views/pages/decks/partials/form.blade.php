{{--
    Shared reviewer form, used by pages::decks.create and pages::decks.edit.
    Left: the form. Right: a live preview of the reviewer's tile on My Reviewers, and (when creating)
    what happens next.

    Expects: $submitLabel; optional $deck (editing) and $cancelUrl.
--}}
@php
    $editing = isset($deck);
    $suggestions = [__('Biology'), __('Spanish vocabulary'), __('World history'), __('Math formulas'), __('Anatomy')];
@endphp

<div class="grid items-start gap-8 lg:grid-cols-[minmax(0,1fr)_20rem]">
    <form wire:submit="save" class="rounded-3xl border border-zinc-200 bg-white p-5 shadow-sm sm:p-7 dark:border-zinc-700/70 dark:bg-zinc-900">
        <div class="space-y-6">
            <div>
                <flux:input
                    wire:model="form.title"
                    :label="__('Title')"
                    type="text"
                    required
                    autofocus
                    maxlength="100"
                    :placeholder="__('e.g. Spanish vocabulary')"
                />
                <div class="mt-2 flex flex-wrap items-center justify-between gap-2">
                    @unless ($editing)
                        {{-- One click fills in a common title --}}
                        <div class="flex flex-wrap items-center gap-1.5" data-test="title-suggestions">
                            <span class="text-xs text-zinc-400 dark:text-zinc-500">{{ __('Try:') }}</span>
                            @foreach ($suggestions as $suggestion)
                                <button
                                    type="button"
                                    x-on:click="$wire.form.title = @js($suggestion)"
                                    class="rounded-full border border-zinc-200 px-2.5 py-0.5 text-xs font-medium text-zinc-600 transition hover:border-brand-500/40 hover:bg-brand-500/5 hover:text-brand-600 dark:border-zinc-700 dark:text-zinc-300 dark:hover:text-brand-300"
                                >{{ $suggestion }}</button>
                            @endforeach
                        </div>
                    @endunless
                    <span class="ms-auto text-xs text-zinc-400 tabular-nums dark:text-zinc-500" x-text="($wire.form.title ?? '').length + ' / 100'"></span>
                </div>
            </div>

            <div>
                <flux:textarea
                    wire:model="form.description"
                    :label="__('Description')"
                    :badge="__('Optional')"
                    rows="4"
                    maxlength="500"
                    :placeholder="__('What is this reviewer about? e.g. Chapters 3 to 5 for the midterm')"
                />
                <p class="mt-2 text-end text-xs text-zinc-400 tabular-nums dark:text-zinc-500" x-text="($wire.form.description ?? '').length + ' / 500'"></p>
            </div>
        </div>

        <div class="mt-7 flex flex-col-reverse gap-2 border-t border-zinc-100 pt-5 sm:flex-row sm:items-center sm:justify-end dark:border-zinc-800">
            <flux:button variant="ghost" :href="$cancelUrl ?? route('dashboard')" wire:navigate>
                {{ __('Cancel') }}
            </flux:button>
            <flux:button variant="primary" type="submit" :icon="$editing ? 'check' : 'plus'" data-test="save-deck-button">
                {{ $submitLabel }}
            </flux:button>
        </div>
    </form>

    <aside class="space-y-5 lg:sticky lg:top-6" aria-label="{{ __('Preview') }}">
        {{-- Live preview of the tile on My Reviewers --}}
        <div>
            <p class="mb-2 flex items-center gap-1.5 text-xs font-semibold tracking-wider text-zinc-400 uppercase dark:text-zinc-500">
                <flux:icon.eye variant="micro" /> {{ __('Preview') }}
            </p>
            <div class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-lg shadow-zinc-950/5 dark:border-zinc-700/70 dark:bg-zinc-900" data-test="deck-preview">
                <div class="flex items-start gap-4">
                    <x-deck-monogram :deck="$deck ?? null" class="size-12 rounded-xl text-xl">
                        <span x-text="(($wire.form.title ?? '').trim()[0] ?? '?').toUpperCase()"></span>
                    </x-deck-monogram>
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-semibold text-zinc-900 dark:text-white" x-text="($wire.form.title ?? '').trim() || @js(__('Your reviewer'))"></p>
                        <p class="mt-0.5 line-clamp-2 min-h-10 text-sm text-zinc-500 dark:text-zinc-400" x-text="($wire.form.description ?? '').trim() || @js(__('No description'))"></p>
                    </div>
                </div>
                <div class="mt-4 h-1.5 rounded-full bg-zinc-100 dark:bg-zinc-800"></div>
                <p class="mt-2 text-xs text-zinc-400 dark:text-zinc-500">
                    {{ $editing ? trans_choice(':count card|:count cards', $deck->cards()->count()) : __('0 cards') }}
                </p>
            </div>
        </div>

        @unless ($editing)
            {{-- What happens next --}}
            <ol class="space-y-3 rounded-2xl border border-dashed border-zinc-300 p-5 dark:border-zinc-700" data-test="next-steps">
                @foreach ([
                    ['icon' => 'pencil', 'title' => __('Name it'), 'text' => __('A subject, a chapter or an exam.')],
                    ['icon' => 'sparkles', 'title' => __('Add cards'), 'text' => __('Write them yourself or let AI make them from your notes.')],
                    ['icon' => 'academic-cap', 'title' => __('Study'), 'text' => __('Flip, swipe, and we schedule what to review next.')],
                ] as $step)
                    <li class="flex gap-3">
                        <span @class([
                            'flex size-7 shrink-0 items-center justify-center rounded-full text-xs font-semibold',
                            'bg-brand-500 text-white' => $loop->first,
                            'bg-zinc-100 text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400' => ! $loop->first,
                        ])>{{ $loop->iteration }}</span>
                        <div class="text-sm">
                            <p class="font-semibold text-zinc-900 dark:text-white">{{ $step['title'] }}</p>
                            <p class="text-zinc-500 dark:text-zinc-400">{{ $step['text'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        @endunless
    </aside>
</div>
