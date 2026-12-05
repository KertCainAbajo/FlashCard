<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <script @nonce>document.documentElement.classList.add('js')</script>
        @include('partials.head', ['title' => __('Welcome')])
    </head>
    <body class="min-h-screen overflow-x-clip bg-white font-sans text-zinc-600 antialiased selection:bg-brand-300/50 selection:text-zinc-900">
        @php
            // Cards for the live study demo in the hero. "right" = the student knew it (swiped left).
            $demoCards = [
                ['front' => __('What is the primary function of the mitochondria?'), 'back' => __('It produces ATP through cellular respiration, supplying most of the energy the cell needs.'), 'right' => true],
                ['front' => __('What is osmosis?'), 'back' => __('The movement of water across a semi-permeable membrane, from a low to a high solute concentration.'), 'right' => false],
                ['front' => __('Which organelle holds the cell\'s genetic material?'), 'back' => __('The nucleus. It stores DNA and controls the cell\'s activities.'), 'right' => true],
                ['front' => __('What do ribosomes do?'), 'back' => __('They build proteins by translating messenger RNA into chains of amino acids.'), 'right' => true],
                ['front' => __('What is the role of the cell membrane?'), 'back' => __('It controls what enters and leaves the cell and protects its contents.'), 'right' => false],
                ['front' => __('Where does photosynthesis take place?'), 'back' => __('In the chloroplasts, which capture light energy to make glucose.'), 'right' => true],
            ];

            // Reviewers listed in the preview's sidebar.
            $demoReviewers = [
                ['title' => __('Biology 101'), 'meta' => __('40 cards · 12 due'), 'progress' => 70, 'active' => true],
                ['title' => __('General Chemistry'), 'meta' => __('56 cards · 5 due'), 'progress' => 45, 'active' => false],
                ['title' => __('Philippine History'), 'meta' => __('32 cards · 20 new'), 'progress' => 15, 'active' => false],
                ['title' => __('Calculus I'), 'meta' => __('28 cards · 3 due'), 'progress' => 85, 'active' => false],
            ];
        @endphp

        {{-- Soft maroon glow on a plain white page --}}
        <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 top-0 h-[1100px] overflow-hidden">
            <div class="anim-blob absolute -top-56 left-1/2 size-[900px] -translate-x-1/2 rounded-full bg-[#f7e6e6] blur-3xl"></div>
            <div class="anim-blob absolute top-[520px] -right-40 size-[460px] rounded-full bg-[#f9eeee] blur-3xl [animation-delay:-7s]"></div>
        </div>

        <div class="relative mx-auto max-w-6xl px-6">
            {{-- Header --}}
            <header class="anim-rise flex items-center justify-between gap-4 py-5">
                <a href="{{ route('home') }}" class="group flex items-center gap-3">
                    <x-app-logo-icon class="size-9 transition duration-300 group-hover:-rotate-6 group-hover:scale-110" />
                    <span class="hidden text-[15px] font-semibold tracking-[0.18em] text-zinc-900 min-[440px]:inline">ACADECARDS</span>
                </a>

                <nav class="flex items-center gap-1 rounded-full border border-brand-500/10 bg-white/70 p-1 text-sm shadow-sm backdrop-blur">
                    <a href="#features" class="hidden rounded-full px-4 py-2 text-zinc-500 transition hover:bg-[#f9eeee] hover:text-brand-600 sm:inline-block">{{ __('Features') }}</a>
                    <a href="#method" class="hidden rounded-full px-4 py-2 text-zinc-500 transition hover:bg-[#f9eeee] hover:text-brand-600 sm:inline-block">{{ __('How it works') }}</a>
                    @auth
                        <a data-ripple href="{{ route('dashboard') }}" class="rounded-full bg-brand-500 px-5 py-2 font-medium whitespace-nowrap text-white shadow-md shadow-brand-500/25 transition hover:bg-brand-600">{{ __('My Reviewers') }}</a>
                    @else
                        <a data-ripple data-open-login href="{{ route('login') }}" class="rounded-full bg-brand-500 px-5 py-2 font-medium whitespace-nowrap text-white shadow-md shadow-brand-500/25 transition hover:bg-brand-600">{{ __('Log in') }}</a>
                    @endauth
                </nav>
            </header>

            <main>
                {{-- Hero --}}
                <section class="pt-16 pb-12 text-center sm:pt-24">
                    <p class="anim-rise mx-auto mb-7 inline-flex items-center gap-2 rounded-full border border-brand-500/15 bg-white/80 px-3.5 py-1.5 text-xs font-medium tracking-wide text-brand-600 shadow-sm backdrop-blur [animation-delay:100ms]">
                        <span class="relative flex size-2">
                            <span class="absolute inline-flex size-full animate-ping rounded-full bg-brand-400 opacity-60 motion-reduce:animate-none"></span>
                            <span class="relative inline-flex size-2 rounded-full bg-brand-500"></span>
                        </span>
                        {{ __('Spaced repetition · AI from your own notes') }}
                    </p>

                    <h1 class="anim-rise mx-auto max-w-4xl font-serif text-5xl leading-[1.04] font-medium tracking-tight text-zinc-900 [animation-delay:200ms] sm:text-6xl lg:text-[5.25rem]">
                        {{ __('Study with intent.') }}
                        <span class="block bg-linear-to-r from-brand-600 via-brand-400 to-brand-600 bg-clip-text pb-2 text-transparent italic">{{ __('Ready, Set, Review!') }}</span>
                    </h1>

                    <p class="anim-rise mx-auto mt-6 max-w-2xl text-lg leading-relaxed text-zinc-600 [animation-delay:300ms]">
                        {{ __('Turn your lecture notes, handouts and readings into focused reviewers. ACADECARDS schedules every card with spaced repetition, so you review each card around the time you are likely to forget it.') }}
                    </p>

                    <div class="anim-rise mt-9 flex flex-wrap items-center justify-center gap-3 [animation-delay:400ms]">
                        @auth
                            <a data-ripple href="{{ route('dashboard') }}" class="group inline-flex items-center gap-2 rounded-full bg-brand-500 px-7 py-3.5 text-sm font-semibold text-white shadow-lg shadow-brand-500/30 transition hover:-translate-y-0.5 hover:bg-brand-600 hover:shadow-xl hover:shadow-brand-500/30">
                                {{ __('Go to My Reviewers') }}
                                <flux:icon.arrow-right variant="micro" class="transition group-hover:translate-x-1" />
                            </a>
                        @else
                            <a data-ripple data-open-login href="{{ route('login') }}" class="group inline-flex items-center gap-2 rounded-full bg-brand-500 px-7 py-3.5 text-sm font-semibold text-white shadow-lg shadow-brand-500/30 transition hover:-translate-y-0.5 hover:bg-brand-600 hover:shadow-xl hover:shadow-brand-500/30">
                                {{ __('Create your first reviewer') }}
                                <flux:icon.arrow-right variant="micro" class="transition group-hover:translate-x-1" />
                            </a>
                        @endauth
                    </div>

                    <ul class="anim-rise mt-7 flex flex-wrap items-center justify-center gap-x-6 gap-y-2 text-sm text-zinc-500 [animation-delay:480ms]">
                        @foreach ([__('Free to use'), __('No ads or tracking'), __('Your reviewers stay private')] as $point)
                            <li class="flex items-center gap-1.5"><flux:icon.check-circle variant="mini" class="size-4 text-brand-400" /> {{ $point }}</li>
                        @endforeach
                    </ul>
                </section>

                {{-- Product preview: the app window with a live study session --}}
                <section aria-hidden="true" class="anim-rise relative mx-auto max-w-5xl pb-8 select-none [animation-delay:560ms]">
                    <div class="overflow-hidden rounded-3xl border border-brand-500/15 bg-white shadow-[0_40px_100px_-30px_rgba(127,29,35,0.35)]">
                        {{-- Window bar --}}
                        <div class="flex items-center gap-4 border-b border-brand-500/10 bg-[#fdfafa] px-5 py-3">
                            <div class="flex gap-1.5">
                                <span class="size-3 rounded-full bg-brand-300/70"></span>
                                <span class="size-3 rounded-full bg-brand-300/45"></span>
                                <span class="size-3 rounded-full bg-brand-300/25"></span>
                            </div>
                            <div class="mx-auto flex min-w-0 items-center gap-2 truncate rounded-full border border-brand-500/10 bg-white px-4 py-1 text-xs whitespace-nowrap text-zinc-400">
                                <flux:icon.lock-closed variant="micro" class="size-3" /> acadecards / study / biology-101
                            </div>
                            <span class="hidden w-12 sm:block"></span>
                        </div>

                        <div class="grid lg:grid-cols-[250px_1fr]">
                            {{-- Sidebar: My Reviewers --}}
                            <aside class="hidden border-e border-brand-500/10 bg-[#fdfafa] p-5 text-start lg:block">
                                <div class="mb-5 flex items-center gap-2">
                                    <x-app-logo-icon class="size-6" />
                                    <span class="text-xs font-semibold tracking-[0.16em] text-zinc-800">ACADECARDS</span>
                                </div>
                                <p class="mb-3 text-[11px] font-semibold uppercase tracking-wider text-zinc-400">{{ __('My Reviewers') }}</p>
                                <ul class="space-y-2">
                                    @foreach ($demoReviewers as $reviewer)
                                        <li @class([
                                            'rounded-xl border p-3',
                                            'border-brand-500/25 bg-white shadow-sm' => $reviewer['active'],
                                            'border-transparent' => ! $reviewer['active'],
                                        ])>
                                            <p @class(['text-sm font-semibold', 'text-brand-600' => $reviewer['active'], 'text-zinc-700' => ! $reviewer['active']])>{{ $reviewer['title'] }}</p>
                                            <p class="mt-0.5 text-[11px] text-zinc-400">{{ $reviewer['meta'] }}</p>
                                            <div class="mt-2 h-1 overflow-hidden rounded-full bg-brand-500/10">
                                                <div class="h-full rounded-full bg-linear-to-r from-brand-300 to-brand-500" style="width: {{ $reviewer['progress'] }}%"></div>
                                            </div>
                                        </li>
                                    @endforeach
                                </ul>
                            </aside>

                            {{-- Study session --}}
                            <div class="relative px-6 py-8 sm:px-12" data-demo>
                                <script type="application/json" data-demo-cards>@json($demoCards)</script>

                                <div class="relative z-10 mx-auto mb-9 flex max-w-md items-center justify-between text-xs">
                                    <span class="flex items-center gap-1.5 font-semibold text-zinc-700">
                                        <flux:icon.arrow-left variant="micro" class="size-3.5 text-zinc-400" /> {{ __('Biology 101') }}
                                    </span>
                                    <div class="flex items-center gap-2">
                                        <span class="inline-flex items-center gap-1 rounded-md bg-green-50 px-2 py-1 font-medium text-green-700 tabular-nums"><flux:icon.check variant="micro" class="size-3.5" /> <span class="inline-block" data-demo-right>9</span></span>
                                        <span class="inline-flex items-center gap-1 rounded-md bg-red-50 px-2 py-1 font-medium text-red-600 tabular-nums"><flux:icon.x-mark variant="micro" class="size-3.5" /> <span class="inline-block" data-demo-wrong>2</span></span>
                                        <span class="ms-1 text-zinc-400 tabular-nums"><span data-demo-index>12</span> / 40</span>
                                    </div>
                                </div>

                                <div class="relative mx-auto max-w-md [perspective:1400px]">
                                    <div class="anim-float absolute inset-0 rounded-3xl border border-brand-500/10 bg-[#f8ecec] [--r:4deg] [--tx:22px] [--ty:-18px]"></div>
                                    <div class="anim-float absolute inset-0 rounded-3xl border border-brand-500/10 bg-[#fcf6f6] [--r:2deg] [--tx:11px] [--ty:-9px] [animation-delay:-2s]"></div>

                                    {{-- The next card, waiting underneath: revealed when the top card is swiped away --}}
                                    <div class="anim-next absolute inset-0 flex flex-col items-center justify-center gap-3 rounded-3xl border border-brand-500/15 bg-white p-8 text-center opacity-0 shadow-xl shadow-brand-500/10">
                                        <p class="text-[11px] uppercase tracking-wider text-zinc-400">{{ __('Question') }}</p>
                                        <p class="font-serif text-2xl leading-snug text-zinc-900" data-demo-next>{{ $demoCards[1]['front'] }}</p>
                                    </div>

                                    {{-- Swipe layer: left for a right answer, right for a wrong one --}}
                                    <div class="anim-swipe relative" data-demo-swipe style="--dir: {{ $demoCards[0]['right'] ? 1 : -1 }}">
                                        <div class="anim-stamp absolute start-5 top-5 z-10 rounded-lg border-4 border-green-500 bg-white/85 px-3 py-1 text-base font-bold tracking-wider text-green-500 uppercase opacity-0 [--rot:-12deg] {{ $demoCards[0]['right'] ? '' : 'hidden' }}" data-demo-stamp-right>{{ __('Right') }}</div>
                                        <div class="anim-stamp absolute end-5 top-5 z-10 rounded-lg border-4 border-red-500 bg-white/85 px-3 py-1 text-base font-bold tracking-wider text-red-500 uppercase opacity-0 [--rot:12deg] {{ $demoCards[0]['right'] ? 'hidden' : '' }}" data-demo-stamp-wrong>{{ __('Wrong') }}</div>

                                        <div class="anim-flip relative h-[290px]">
                                            <div class="backface-hidden absolute inset-0 flex flex-col items-center justify-center gap-3 rounded-3xl border border-brand-500/15 bg-white p-8 text-center shadow-2xl shadow-brand-500/15">
                                                <p class="text-[11px] uppercase tracking-wider text-zinc-400">{{ __('Question') }}</p>
                                                <p class="font-serif text-2xl leading-snug text-zinc-900" data-demo-front>{{ $demoCards[0]['front'] }}</p>
                                            </div>
                                            <div class="backface-hidden absolute inset-0 flex [transform:rotateY(180deg)] flex-col items-center justify-center gap-3 rounded-3xl border border-brand-500/15 bg-linear-to-br from-white to-[#fbf3f3] p-8 text-center shadow-2xl shadow-brand-500/15">
                                                <p class="text-[11px] uppercase tracking-wider text-zinc-400">{{ __('Answer') }}</p>
                                                <p class="font-serif text-xl leading-snug text-zinc-900" data-demo-back>{{ $demoCards[0]['back'] }}</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="relative mx-auto mt-6 h-6 max-w-md text-sm">
                                    <p class="anim-hint-front absolute inset-0 flex items-center justify-center gap-2 text-zinc-500">
                                        {{ __('Tap the card to see the answer.') }}
                                        <kbd class="rounded border border-zinc-200 bg-white px-1.5 py-0.5 font-sans text-[10px] text-zinc-500">Space</kbd>
                                    </p>
                                    <p class="anim-hint-back absolute inset-0 flex items-center justify-center gap-3 opacity-0">
                                        <span class="flex items-center gap-1 font-medium text-green-600"><flux:icon.arrow-left variant="mini" /> {{ __('Right') }}</span>
                                        <span class="text-zinc-500">{{ __('Swipe the card') }}</span>
                                        <span class="flex items-center gap-1 font-medium text-red-600">{{ __('Wrong') }} <flux:icon.arrow-right variant="mini" /></span>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- Key facts --}}
                <dl class="anim-rise mx-auto grid max-w-3xl grid-cols-3 divide-x divide-brand-500/10 py-10 text-center [animation-delay:640ms]">
                    @foreach ([[__('Method'), __('Spaced repetition')], [__('Sources'), __('PDF, DOCX, photos')], [__('Price'), __('Free')]] as [$label, $value])
                        <div class="px-3">
                            <dt class="text-xs uppercase tracking-wider text-zinc-400">{{ $label }}</dt>
                            <dd class="mt-1 font-serif text-lg text-zinc-900 sm:text-xl">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>

                {{-- Features: bento grid --}}
                <section id="features" class="scroll-mt-8 py-20">
                    <div class="mx-auto max-w-2xl text-center" data-reveal>
                        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-brand-500">{{ __('Features') }}</p>
                        <h2 class="mt-4 font-serif text-4xl font-medium tracking-tight text-zinc-900 sm:text-5xl">{{ __('Everything a reviewer needs, nothing it does not.') }}</h2>
                    </div>

                    <div class="mt-14 grid gap-5 lg:grid-cols-3">
                        {{-- AI from notes (wide) --}}
                        <article data-reveal class="group rounded-3xl border border-brand-500/10 bg-linear-to-br from-[#fdf7f7] to-white p-8 transition duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-brand-500/10 lg:col-span-2">
                            <div class="flex flex-col gap-8 sm:flex-row sm:items-center">
                                <div class="flex-1">
                                    <div class="flex size-11 items-center justify-center rounded-xl bg-white text-brand-500 shadow-sm"><flux:icon.sparkles class="size-5" /></div>
                                    <h3 class="mt-6 text-lg font-semibold text-zinc-900">{{ __('Generate from your notes') }}</h3>
                                    <p class="mt-2 leading-relaxed text-zinc-500">{{ __('Upload PDFs, Word files or photos of handouts and let AI draft the cards. You review and edit every card before it is saved.') }}</p>
                                </div>
                                <div aria-hidden="true" class="flex items-center gap-4 sm:w-72">
                                    <div class="flex flex-col gap-2">
                                        @foreach ([['PDF', 'lecture-3.pdf'], ['DOCX', 'chapter-4.docx'], ['JPG', 'board.jpg']] as $i => [$type, $file])
                                            <span class="anim-float flex items-center gap-2 rounded-lg border border-brand-500/10 bg-white px-2.5 py-1.5 text-[11px] whitespace-nowrap text-zinc-600 shadow-sm [--ty:0px]" style="animation-delay: -{{ $i * 1.5 }}s">
                                                <span class="rounded bg-brand-500 px-1 py-0.5 text-[9px] font-bold text-white">{{ $type }}</span>{{ $file }}
                                            </span>
                                        @endforeach
                                    </div>
                                    <flux:icon.arrow-right class="size-5 shrink-0 text-brand-300" />
                                    <div class="relative h-20 w-16 shrink-0">
                                        <span class="absolute inset-0 translate-x-2 -translate-y-2 rotate-6 rounded-lg border border-brand-500/15 bg-[#f8ecec]"></span>
                                        <span class="absolute inset-0 translate-x-1 -translate-y-1 rotate-3 rounded-lg border border-brand-500/15 bg-[#fcf6f6]"></span>
                                        <span class="absolute inset-0 flex flex-col justify-center gap-1.5 rounded-lg border border-brand-500/20 bg-white px-2 shadow-sm">
                                            <span class="h-1 rounded bg-brand-300"></span><span class="h-1 w-2/3 rounded bg-brand-300/50"></span>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </article>

                        {{-- Spaced repetition --}}
                        <article data-reveal style="--delay: 110ms" class="rounded-3xl border border-brand-500/10 bg-white p-8 transition duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-brand-500/10">
                            <div class="flex size-11 items-center justify-center rounded-xl bg-[#f8ecec] text-brand-500"><flux:icon.arrow-path class="size-5" /></div>
                            <h3 class="mt-6 text-lg font-semibold text-zinc-900">{{ __('Spaced repetition') }}</h3>
                            <p class="mt-2 leading-relaxed text-zinc-500">{{ __('Cards you know come back later; cards you miss come back sooner.') }}</p>
                            <ol aria-hidden="true" class="mt-6 flex items-center justify-between">
                                @foreach ([__('Today'), __('1d'), __('3d'), __('1w'), __('3w')] as $i => $step)
                                    <li class="flex flex-col items-center gap-1.5">
                                        <span @class(['rounded-full', 'size-3 bg-brand-500 ring-4 ring-brand-500/15' => $i === 0, 'size-2.5 bg-brand-300' => $i > 0])></span>
                                        <span class="text-[11px] text-zinc-400">{{ $step }}</span>
                                    </li>
                                    @if (! $loop->last)
                                        <li aria-hidden="true" class="mb-5 h-px flex-1 bg-linear-to-r from-brand-300 to-brand-300/40"></li>
                                    @endif
                                @endforeach
                            </ol>
                        </article>

                        {{-- Swipe right or wrong --}}
                        <article data-reveal style="--delay: 60ms" class="rounded-3xl border border-brand-500/10 bg-white p-8 transition duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-brand-500/10">
                            <div class="flex size-11 items-center justify-center rounded-xl bg-[#f8ecec] text-brand-500"><flux:icon.hand-raised class="size-5" /></div>
                            <h3 class="mt-6 text-lg font-semibold text-zinc-900">{{ __('Flip, then swipe') }}</h3>
                            <p class="mt-2 leading-relaxed text-zinc-500">{{ __('Swipe left if you knew it, right if you missed it. Missed cards return in the same session.') }}</p>
                            <div aria-hidden="true" class="mt-6 flex items-center justify-center gap-4 text-xs font-semibold">
                                <span class="flex items-center gap-1 rounded-full bg-green-50 px-3 py-1.5 text-green-700"><flux:icon.arrow-left variant="micro" /> {{ __('Right') }}</span>
                                <span class="h-12 w-9 rotate-[-8deg] rounded-md border border-brand-500/20 bg-white shadow-sm"></span>
                                <span class="flex items-center gap-1 rounded-full bg-red-50 px-3 py-1.5 text-red-600">{{ __('Wrong') }} <flux:icon.arrow-right variant="micro" /></span>
                            </div>
                        </article>

                        {{-- Eye comfort (wide) --}}
                        <article data-reveal style="--delay: 170ms" class="rounded-3xl border border-brand-500/10 bg-linear-to-br from-white to-[#fdf7f7] p-8 transition duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-brand-500/10 lg:col-span-2">
                            <div class="flex flex-col gap-8 sm:flex-row sm:items-center">
                                <div class="flex-1">
                                    <div class="flex size-11 items-center justify-center rounded-xl bg-white text-brand-500 shadow-sm"><flux:icon.eye class="size-5" /></div>
                                    <h3 class="mt-6 text-lg font-semibold text-zinc-900">{{ __('Easy on your eyes') }}</h3>
                                    <p class="mt-2 leading-relaxed text-zinc-500">{{ __('Built for long study nights: a warm screen tint, calm mode without motion, larger text and gentle reminders to rest your eyes.') }}</p>
                                </div>
                                <ul aria-hidden="true" class="grid grid-cols-2 gap-2 text-sm sm:w-80">
                                    @foreach ([['moon', __('Warm tint')], ['pause-circle', __('Calm mode')], ['magnifying-glass-plus', __('Larger text')], ['clock', __('Break reminders')]] as [$icon, $label])
                                        <li class="flex items-center gap-2 rounded-xl border border-brand-500/10 bg-white px-3 py-2.5 whitespace-nowrap text-zinc-700 shadow-sm">
                                            <flux:icon :name="$icon" variant="mini" class="size-4 text-brand-400" /> {{ $label }}
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        </article>
                    </div>
                </section>

                {{-- How it works --}}
                <section id="method" class="scroll-mt-8 py-20">
                    <div class="mx-auto max-w-2xl text-center" data-reveal>
                        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-brand-500">{{ __('How it works') }}</p>
                        <h2 class="mt-4 font-serif text-4xl font-medium tracking-tight text-zinc-900 sm:text-5xl">{{ __('Three steps to a better review.') }}</h2>
                    </div>

                    <ol class="relative mt-16 grid gap-10 md:grid-cols-3 md:gap-6">
                        <li aria-hidden="true" class="absolute top-7 right-[16%] left-[16%] hidden h-px bg-linear-to-r from-brand-300/40 via-brand-300 to-brand-300/40 md:block"></li>
                        @foreach ([
                            [__('Build a reviewer'), __('Write your own question-and-answer cards, or generate a first draft from your course materials.')],
                            [__('Study a little each day'), __('Each session mixes the cards that are due with a few new ones, so the workload stays steady.')],
                            [__('Mark it right or wrong'), __('Be honest: your answer sets the next review date. Over time, review shifts to the material you find hardest.')],
                        ] as $i => [$title, $text])
                            <li data-reveal style="--delay: {{ $i * 140 }}ms" class="relative text-center">
                                <span class="relative mx-auto flex size-14 items-center justify-center rounded-full border border-brand-500/20 bg-white font-serif text-2xl text-brand-500 shadow-md shadow-brand-500/10">{{ $i + 1 }}</span>
                                <h3 class="mt-6 text-lg font-semibold text-zinc-900">{{ $title }}</h3>
                                <p class="mx-auto mt-2 max-w-xs leading-relaxed text-zinc-500">{{ $text }}</p>
                            </li>
                        @endforeach
                    </ol>
                </section>
            </main>

            {{-- Closing call to action --}}
            <section data-reveal class="relative mb-16 overflow-hidden rounded-3xl bg-linear-to-br from-[#f4e0e1] via-[#f9eeee] to-white px-8 py-16 text-center sm:px-16">
                <div aria-hidden="true" class="anim-blob absolute -right-20 -bottom-24 size-72 rounded-full bg-brand-300/30 blur-3xl"></div>
                <h2 class="relative font-serif text-4xl font-medium tracking-tight text-zinc-900 sm:text-5xl">{{ __('Your next exam starts with one reviewer.') }}</h2>
                <p class="relative mx-auto mt-4 max-w-xl text-zinc-600">{{ __('Set it up in minutes, study a little every day, and walk in prepared.') }}</p>
                <div class="relative mt-8 flex justify-center">
                    @auth
                        <a data-ripple href="{{ route('dashboard') }}" class="rounded-full bg-brand-500 px-7 py-3.5 text-sm font-semibold text-white shadow-lg shadow-brand-500/30 transition hover:-translate-y-0.5 hover:bg-brand-600">{{ __('Go to My Reviewers') }}</a>
                    @else
                        <a data-ripple data-open-login href="{{ route('login') }}" class="rounded-full bg-brand-500 px-7 py-3.5 text-sm font-semibold text-white shadow-lg shadow-brand-500/30 transition hover:-translate-y-0.5 hover:bg-brand-600">{{ __('Get started, it is free') }}</a>
                    @endauth
                </div>
                <p class="relative mt-8 text-xs text-zinc-500">
                    <a href="{{ route('privacy') }}" class="transition hover:text-brand-600">{{ __('Privacy Policy') }}</a>
                    <span class="mx-2 text-brand-300" aria-hidden="true">&middot;</span>
                    <a href="{{ route('terms') }}" class="transition hover:text-brand-600">{{ __('Terms of Use') }}</a>
                </p>
            </section>
        </div>

        <script @nonce>
            // Live study demo in the hero: each loop flips a card, swipes it left (right answer) or right
            // (wrong answer), counts the answer at the moment of the swipe, then shows the next card.
            (() => {
                const demo = document.querySelector('[data-demo]');
                const still = document.documentElement.hasAttribute('data-calm')
                    || window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                if (!demo || still) return; // with motion off the first card simply stays still

                const cards = JSON.parse(demo.querySelector('[data-demo-cards]').textContent);
                const el = (name) => demo.querySelector(`[data-demo-${name}]`);
                const swipe = el('swipe');
                const LOOP_MS = 10000;
                const COUNT_AT = 0.72; // when the stamp appears and the card leaves
                const counts = { right: 9, wrong: 2, index: 12 };
                let current = 0;

                // Keyframes are set on the running animation for each card, because some browsers keep the first
                // value of a CSS variable used inside @keyframes and would swipe every card the same way.
                const swipeFrames = (dir) => {
                    const ease = 'cubic-bezier(0.4, 0, 0.2, 1)';
                    const away = { transform: `translateX(${-130 * dir}%) rotate(${-14 * dir}deg)`, opacity: 0 };
                    return [
                        { offset: 0, transform: 'none', opacity: 1, easing: ease },
                        { offset: 0.62, transform: 'none', opacity: 1, easing: ease },
                        { offset: 0.74, transform: `translateX(${-42 * dir}px) rotate(${-3 * dir}deg)`, opacity: 1, easing: ease },
                        { offset: 0.86, ...away, easing: ease },
                        { offset: 1, ...away },
                    ];
                };
                const setDirection = (dir) => {
                    swipe.style.setProperty('--dir', dir);
                    const animation = swipe.getAnimations?.().find((a) => a.animationName === 'card-swipe');
                    animation?.effect?.setKeyframes?.(swipeFrames(dir));
                };

                const bump = (node) => {
                    node.classList.remove('anim-bump');
                    void node.offsetWidth; // restart the animation
                    node.classList.add('anim-bump');
                };

                // Count the current card as it is swiped away.
                const scheduleCount = () => setTimeout(() => {
                    const counter = cards[current].right ? 'right' : 'wrong';
                    counts[counter]++;
                    counts.index = counts.index >= 40 ? 1 : counts.index + 1;
                    el(counter).textContent = counts[counter];
                    el('index').textContent = counts.index;
                    bump(el(counter));
                }, LOOP_MS * COUNT_AT);

                setDirection(cards[0].right ? 1 : -1);
                scheduleCount();

                // At the end of each loop (top card hidden), load the next card in place.
                swipe.addEventListener('animationiteration', (event) => {
                    if (event.target !== swipe) return;

                    current = (current + 1) % cards.length;
                    const next = cards[current];
                    el('front').textContent = next.front;
                    el('next').textContent = cards[(current + 1) % cards.length].front;
                    el('back').textContent = next.back;
                    setDirection(next.right ? 1 : -1);
                    el('stamp-right').classList.toggle('hidden', !next.right);
                    el('stamp-wrong').classList.toggle('hidden', next.right);
                    scheduleCount();
                });
            })();

            // Fade sections in as they scroll into view.
            (() => {
                const items = document.querySelectorAll('[data-reveal]');
                if (!('IntersectionObserver' in window)) {
                    items.forEach((el) => el.classList.add('is-visible'));
                    return;
                }
                const observer = new IntersectionObserver((entries) => {
                    entries.forEach((entry) => {
                        if (entry.isIntersecting) {
                            entry.target.classList.add('is-visible');
                            observer.unobserve(entry.target);
                        }
                    });
                }, { threshold: 0.15, rootMargin: '0px 0px -40px 0px' });
                items.forEach((el) => observer.observe(el));
            })();
        </script>

        @guest
            @include('partials.login-dialog', ['open' => $showLogin ?? false])
        @endguest

        @fluxScripts(['nonce' => \Illuminate\Support\Facades\Vite::cspNonce()])
    </body>
</html>
