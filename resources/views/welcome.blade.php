<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <script>document.documentElement.classList.add('js')</script>
        @include('partials.head', ['title' => __('Welcome')])
    </head>
    <body class="min-h-screen overflow-x-clip bg-white font-sans text-zinc-600 antialiased selection:bg-brand-300/50 selection:text-zinc-900">
        {{-- Soft pink background: drifting blobs on a plain white page --}}
        <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 top-0 h-[900px] overflow-hidden">
            <div class="anim-blob absolute -top-40 right-[-10%] size-[640px] rounded-full bg-[#fde2ee] blur-3xl"></div>
            <div class="anim-blob absolute top-40 -left-40 size-[480px] rounded-full bg-[#fff0f6] blur-3xl [animation-delay:-7s]"></div>
        </div>

        <div class="relative mx-auto max-w-6xl px-6">
            {{-- Header --}}
            <header class="anim-rise flex items-center justify-between border-b border-brand-500/10 py-5">
                <a href="{{ route('home') }}" class="group flex items-center gap-3">
                    <x-app-logo-icon class="size-9 transition duration-300 group-hover:-rotate-6 group-hover:scale-110" />
                    <span class="text-[15px] font-semibold tracking-[0.18em] text-zinc-900">ACADECARDS</span>
                </a>

                <nav class="flex items-center gap-1 text-sm">
                    <a href="#features" class="hidden rounded-md px-3 py-2 text-zinc-500 transition hover:text-brand-600 sm:inline-block">{{ __('Features') }}</a>
                    <a href="#method" class="hidden rounded-md px-3 py-2 text-zinc-500 transition hover:text-brand-600 sm:inline-block">{{ __('How it works') }}</a>
                    <span class="mx-2 hidden h-5 w-px bg-brand-500/15 sm:block"></span>
                    @auth
                        <a data-ripple href="{{ route('dashboard') }}" class="rounded-full bg-brand-500 px-5 py-2 font-medium text-white shadow-md shadow-brand-500/25 transition hover:-translate-y-0.5 hover:bg-brand-600">{{ __('My Reviewers') }}</a>
                    @else
                        <a href="{{ route('login') }}" class="rounded-md px-3 py-2 font-medium text-zinc-700 transition hover:text-brand-600">{{ __('Log in') }}</a>
                        @if (Route::has('register'))
                            <a data-ripple href="{{ route('register') }}" class="rounded-full bg-brand-500 px-5 py-2 font-medium text-white shadow-md shadow-brand-500/25 transition hover:-translate-y-0.5 hover:bg-brand-600">{{ __('Sign up') }}</a>
                        @endif
                    @endauth
                </nav>
            </header>

            <main>
                {{-- Hero --}}
                <section class="grid items-center gap-16 py-20 lg:grid-cols-[1.1fr_1fr] lg:py-24">
                    <div>
                        <p class="anim-rise mb-6 inline-flex items-center gap-2 rounded-full border border-brand-500/15 bg-white/70 px-3 py-1.5 text-xs font-medium tracking-wide text-brand-600 shadow-sm backdrop-blur [animation-delay:100ms]">
                            <span class="relative flex size-2">
                                <span class="absolute inline-flex size-full animate-ping rounded-full motion-reduce:animate-none bg-brand-400 opacity-60"></span>
                                <span class="relative inline-flex size-2 rounded-full bg-brand-500"></span>
                            </span>
                            {{ __('A study platform for serious learners') }}
                        </p>

                        <h1 class="anim-rise font-serif text-5xl leading-[1.05] font-medium tracking-tight text-zinc-900 [animation-delay:200ms] sm:text-6xl lg:text-[4.25rem]">
                            {{ __('Study with intent.') }}<br>
                            <span class="bg-linear-to-r from-brand-600 via-brand-400 to-brand-600 bg-clip-text pe-2 text-transparent italic">{{ __('Ace the exam.') }}</span>
                        </h1>

                        <p class="anim-rise mt-7 max-w-xl text-lg leading-relaxed text-zinc-600 [animation-delay:300ms]">
                            {{ __('Turn your lecture notes, handouts and readings into focused reviewers. ACADECARDS schedules every card with spaced repetition, so you review each card around the time you are likely to forget it.') }}
                        </p>

                        <div class="anim-rise mt-10 flex flex-wrap items-center gap-3 [animation-delay:400ms]">
                            @auth
                                <a data-ripple href="{{ route('dashboard') }}" class="group inline-flex items-center gap-2 rounded-full bg-brand-500 px-6 py-3 text-sm font-semibold text-white shadow-lg shadow-brand-500/30 transition hover:-translate-y-0.5 hover:bg-brand-600 hover:shadow-xl hover:shadow-brand-500/30">
                                    {{ __('Go to My Reviewers') }}
                                    <flux:icon.arrow-right variant="micro" class="transition group-hover:translate-x-1" />
                                </a>
                            @else
                                @if (Route::has('register'))
                                    <a data-ripple href="{{ route('register') }}" class="group inline-flex items-center gap-2 rounded-full bg-brand-500 px-6 py-3 text-sm font-semibold text-white shadow-lg shadow-brand-500/30 transition hover:-translate-y-0.5 hover:bg-brand-600 hover:shadow-xl hover:shadow-brand-500/30">
                                        {{ __('Create your first reviewer') }}
                                        <flux:icon.arrow-right variant="micro" class="transition group-hover:translate-x-1" />
                                    </a>
                                @endif
                                <a data-ripple href="{{ route('login') }}" class="rounded-full border border-brand-500/20 bg-white px-6 py-3 text-sm font-semibold text-zinc-800 transition hover:-translate-y-0.5 hover:border-brand-500/40 hover:text-brand-600">
                                    {{ __('Log in') }}
                                </a>
                            @endauth
                        </div>

                        <dl class="anim-rise mt-14 grid max-w-lg grid-cols-3 gap-6 border-t border-brand-500/10 pt-6 [animation-delay:500ms]">
                            <div>
                                <dt class="text-xs uppercase tracking-wider text-zinc-400">{{ __('Method') }}</dt>
                                <dd class="mt-1 font-serif text-lg text-zinc-900">{{ __('Spaced repetition') }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs uppercase tracking-wider text-zinc-400">{{ __('Sources') }}</dt>
                                <dd class="mt-1 font-serif text-lg text-zinc-900">{{ __('PDF, DOCX, photos') }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs uppercase tracking-wider text-zinc-400">{{ __('Price') }}</dt>
                                <dd class="mt-1 font-serif text-lg text-zinc-900">{{ __('Free') }}</dd>
                            </div>
                        </dl>
                    </div>

                    {{-- Flashcard preview: acts out a study session. Each card is flipped, then swiped left (right answer) or right (wrong answer); the next card follows. --}}
                    @php
                        $demoCards = [
                            ['front' => __('What is the primary function of the mitochondria?'), 'back' => __('It produces ATP through cellular respiration, supplying most of the energy the cell needs.'), 'right' => true],
                            ['front' => __('What is osmosis?'), 'back' => __('The movement of water across a semi-permeable membrane, from a low to a high solute concentration.'), 'right' => false],
                            ['front' => __('Which organelle holds the cell\'s genetic material?'), 'back' => __('The nucleus. It stores DNA and controls the cell\'s activities.'), 'right' => true],
                            ['front' => __('What do ribosomes do?'), 'back' => __('They build proteins by translating messenger RNA into chains of amino acids.'), 'right' => true],
                            ['front' => __('What is the role of the cell membrane?'), 'back' => __('It controls what enters and leaves the cell and protects its contents.'), 'right' => false],
                            ['front' => __('Where does photosynthesis take place?'), 'back' => __('In the chloroplasts, which capture light energy to make glucose.'), 'right' => true],
                        ];
                    @endphp
                    <div aria-hidden="true" class="anim-rise relative mx-auto w-full max-w-md select-none [animation-delay:350ms]" data-demo>
                        <script type="application/json" data-demo-cards>@json($demoCards)</script>

                        {{-- Session bar, as on the study page --}}
                        <div class="relative z-10 mb-10 flex items-center justify-between text-xs">
                            <span class="font-semibold uppercase tracking-[0.16em] text-brand-500">{{ __('Biology 101') }}</span>
                            <div class="flex items-center gap-2">
                                <span class="inline-flex items-center gap-1 rounded-md bg-green-50 px-2 py-1 font-medium text-green-700 tabular-nums"><flux:icon.check variant="micro" class="size-3.5" /> <span class="inline-block" data-demo-right>9</span></span>
                                <span class="inline-flex items-center gap-1 rounded-md bg-red-50 px-2 py-1 font-medium text-red-600 tabular-nums"><flux:icon.x-mark variant="micro" class="size-3.5" /> <span class="inline-block" data-demo-wrong>2</span></span>
                                <span class="ms-1 text-zinc-400 tabular-nums"><span data-demo-index>12</span> / 40</span>
                            </div>
                        </div>

                        <div class="relative [perspective:1400px]">
                            <div class="anim-float absolute inset-0 rounded-3xl border border-brand-500/10 bg-[#fdeef4] [--r:5deg] [--tx:28px] [--ty:-22px]"></div>
                            <div class="anim-float absolute inset-0 rounded-3xl border border-brand-500/10 bg-[#fff5f9] [--r:2.5deg] [--tx:14px] [--ty:-11px] [animation-delay:-2s]"></div>

                            {{-- The next card, waiting underneath: revealed when the top card is swiped away --}}
                            <div class="anim-next absolute inset-0 flex flex-col items-center justify-center gap-4 rounded-3xl border border-brand-500/15 bg-white p-10 text-center opacity-0 shadow-xl shadow-brand-500/10">
                                <p class="text-xs uppercase tracking-wider text-zinc-400">{{ __('Front') }}</p>
                                <p class="font-serif text-[1.75rem] leading-snug text-zinc-900" data-demo-next>{{ $demoCards[1]['front'] }}</p>
                            </div>

                            {{-- Swipe layer: --dir 1 = swipe left (right answer), -1 = swipe right (wrong answer) --}}
                            <div class="anim-swipe relative" data-demo-swipe style="--dir: {{ $demoCards[0]['right'] ? 1 : -1 }}">
                                <div class="anim-stamp absolute start-6 top-6 z-10 rounded-lg border-4 border-green-500 bg-white/85 px-3 py-1 text-lg font-bold tracking-wider text-green-500 uppercase opacity-0 [--rot:-12deg] {{ $demoCards[0]['right'] ? '' : 'hidden' }}" data-demo-stamp-right>{{ __('Right') }}</div>
                                <div class="anim-stamp absolute end-6 top-6 z-10 rounded-lg border-4 border-red-500 bg-white/85 px-3 py-1 text-lg font-bold tracking-wider text-red-500 uppercase opacity-0 [--rot:12deg] {{ $demoCards[0]['right'] ? 'hidden' : '' }}" data-demo-stamp-wrong>{{ __('Wrong') }}</div>

                                <div class="anim-flip relative h-[340px]">
                                    {{-- Front --}}
                                    <div class="backface-hidden absolute inset-0 flex flex-col items-center justify-center gap-4 rounded-3xl border border-brand-500/15 bg-white p-10 text-center shadow-2xl shadow-brand-500/15">
                                        <p class="text-xs uppercase tracking-wider text-zinc-400">{{ __('Front') }}</p>
                                        <p class="font-serif text-[1.75rem] leading-snug text-zinc-900" data-demo-front>{{ $demoCards[0]['front'] }}</p>
                                    </div>

                                    {{-- Back --}}
                                    <div class="backface-hidden absolute inset-0 flex [transform:rotateY(180deg)] flex-col items-center justify-center gap-4 rounded-3xl border border-brand-500/15 bg-linear-to-br from-white to-[#fff3f8] p-10 text-center shadow-2xl shadow-brand-500/15">
                                        <p class="text-xs uppercase tracking-wider text-zinc-400">{{ __('Back') }}</p>
                                        <p class="font-serif text-2xl leading-snug text-zinc-900" data-demo-back>{{ $demoCards[0]['back'] }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Hints under the card, as on the study page --}}
                        <div class="relative mt-6 h-6 text-sm">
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
                </section>
            </main>
        </div>

        <div class="relative mx-auto max-w-6xl px-6">
            {{-- Features --}}
            <section id="features" class="scroll-mt-8 border-t border-brand-500/10 py-24">
                <div class="max-w-2xl" data-reveal>
                    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-brand-500">{{ __('Features') }}</p>
                    <h2 class="mt-4 font-serif text-4xl font-medium tracking-tight text-zinc-900 sm:text-5xl">{{ __('Everything a reviewer needs, nothing it does not.') }}</h2>
                </div>

                <div class="mt-14 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ([
                        ['icon' => 'book-open', 'title' => __('Reviewers by subject'), 'text' => __('Organize cards into reviewers for each course, chapter or exam, and edit them as the term goes on.')],
                        ['icon' => 'arrow-path', 'title' => __('Spaced repetition'), 'text' => __('Flip a card, then swipe left if you knew it or right if you missed it. Missed cards come back in the same session; known ones wait longer.')],
                        ['icon' => 'document-text', 'title' => __('Generate from notes'), 'text' => __('Upload PDFs, Word files or photos of handouts and let AI draft the cards. You review every card before it is saved.')],
                        ['icon' => 'chart-bar', 'title' => __('Know what is due'), 'text' => __('See how many cards are due and new in every reviewer, and start a focused session in one click.')],
                    ] as $i => $feature)
                        <div data-reveal style="--delay: {{ $i * 110 }}ms" class="group rounded-2xl border border-brand-500/10 bg-white p-7 shadow-sm transition duration-300 hover:-translate-y-1.5 hover:border-brand-500/25 hover:shadow-xl hover:shadow-brand-500/10">
                            <div class="flex size-11 items-center justify-center rounded-xl bg-[#fdeef4] text-brand-500 transition duration-300 group-hover:scale-110 group-hover:bg-brand-500 group-hover:text-white">
                                <flux:icon :name="$feature['icon']" class="size-5" />
                            </div>
                            <h3 class="mt-6 font-semibold text-zinc-900">{{ $feature['title'] }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-zinc-500">{{ $feature['text'] }}</p>
                        </div>
                    @endforeach
                </div>
            </section>

            {{-- Method --}}
            <section id="method" class="scroll-mt-8 border-t border-brand-500/10 py-24">
                <div class="grid gap-12 lg:grid-cols-[1fr_2fr]">
                    <div data-reveal>
                        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-brand-500">{{ __('How it works') }}</p>
                        <h2 class="mt-4 font-serif text-4xl font-medium tracking-tight text-zinc-900 sm:text-5xl">{{ __('Three steps to a better review.') }}</h2>
                    </div>

                    <ol class="space-y-4">
                        @foreach ([
                            [__('Build a reviewer'), __('Write your own question-and-answer cards, or generate a first draft from your course materials.')],
                            [__('Study a little each day'), __('Each session mixes the cards that are due with a few new ones, so the workload stays steady.')],
                            [__('Mark it right or wrong'), __('Be honest: your answer sets the next review date. Over time, review shifts to the material you find hardest.')],
                        ] as $i => [$title, $text])
                            <li data-reveal style="--delay: {{ $i * 140 }}ms" class="group grid grid-cols-[4.5rem_1fr] gap-4 rounded-2xl border border-transparent p-6 transition duration-300 hover:border-brand-500/15 hover:bg-[#fff7fa]">
                                <span class="font-serif text-4xl text-brand-300 transition duration-300 group-hover:text-brand-500">{{ sprintf('%02d', $i + 1) }}</span>
                                <div>
                                    <h3 class="text-lg font-semibold text-zinc-900">{{ $title }}</h3>
                                    <p class="mt-1.5 leading-relaxed text-zinc-500">{{ $text }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </section>

            {{-- Closing call to action --}}
            <section data-reveal class="relative mb-20 overflow-hidden rounded-3xl bg-linear-to-br from-[#fde2ee] via-[#fff0f6] to-white px-8 py-16 text-center sm:px-16">
                <div aria-hidden="true" class="anim-blob absolute -right-20 -bottom-24 size-72 rounded-full bg-brand-300/30 blur-3xl"></div>
                <h2 class="relative font-serif text-4xl font-medium tracking-tight text-zinc-900 sm:text-5xl">{{ __('Your next exam starts with one reviewer.') }}</h2>
                <p class="relative mx-auto mt-4 max-w-xl text-zinc-600">{{ __('Set it up in minutes, study a little every day, and walk in prepared.') }}</p>
                <div class="relative mt-8 flex justify-center">
                    @auth
                        <a data-ripple href="{{ route('dashboard') }}" class="rounded-full bg-brand-500 px-7 py-3 text-sm font-semibold text-white shadow-lg shadow-brand-500/30 transition hover:-translate-y-0.5 hover:bg-brand-600">{{ __('Go to My Reviewers') }}</a>
                    @else
                        <a data-ripple href="{{ Route::has('register') ? route('register') : route('login') }}" class="rounded-full bg-brand-500 px-7 py-3 text-sm font-semibold text-white shadow-lg shadow-brand-500/30 transition hover:-translate-y-0.5 hover:bg-brand-600">{{ __('Get started, it is free') }}</a>
                    @endauth
                </div>
                <p class="relative mt-8 text-xs text-zinc-500">
                    <a href="{{ route('privacy') }}" class="transition hover:text-brand-600">{{ __('Privacy Policy') }}</a>
                    <span class="mx-2 text-brand-300" aria-hidden="true">&middot;</span>
                    <a href="{{ route('terms') }}" class="transition hover:text-brand-600">{{ __('Terms of Use') }}</a>
                </p>
            </section>
        </div>

        <script>
            // Demo card: when a card has been swiped off (end of each animation loop, while it is hidden),
            // count the answer and load the next card, so the preview plays like a real study session.
            (() => {
                const demo = document.querySelector('[data-demo]');
                if (!demo) return;
                const cards = JSON.parse(demo.querySelector('[data-demo-cards]').textContent);
                const el = (name) => demo.querySelector(`[data-demo-${name}]`);
                const swipe = el('swipe');
                const counts = { right: 9, wrong: 2, index: 12 };
                let current = 0;

                // Swipe left for a right answer (dir 1), right for a wrong one (dir -1). The keyframes are rewritten
                // directly on the running animation, because some browsers keep the first value of a CSS variable used
                // inside @keyframes and would swipe every card the same way.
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
                setDirection(cards[0].right ? 1 : -1);

                const bump = (node) => {
                    node.classList.remove('anim-bump');
                    void node.offsetWidth; // restart the animation
                    node.classList.add('anim-bump');
                };

                swipe.addEventListener('animationiteration', (event) => {
                    if (event.target !== swipe) return;

                    const answered = cards[current];
                    const counter = answered.right ? 'right' : 'wrong';
                    counts[counter]++;
                    counts.index = counts.index >= 40 ? 1 : counts.index + 1;
                    el(counter).textContent = counts[counter];
                    el('index').textContent = counts.index;
                    bump(el(counter));

                    current = (current + 1) % cards.length;
                    const next = cards[current];
                    el('front').textContent = next.front;
                    el('next').textContent = cards[(current + 1) % cards.length].front;
                    el('back').textContent = next.back;
                    setDirection(next.right ? 1 : -1);
                    el('stamp-right').classList.toggle('hidden', !next.right);
                    el('stamp-wrong').classList.toggle('hidden', next.right);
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

        @fluxScripts
    </body>
</html>
