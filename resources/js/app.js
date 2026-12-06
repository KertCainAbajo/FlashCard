/*
 * Click effects for every button: a ripple spreads from where you clicked
 * (the press-in effect is CSS, see "Button click effects" in app.css).
 *
 * Applies to <button>, Flux buttons, sidebar/nav items and anything marked data-ripple.
 * Skips the study flashcard (it is swiped), disabled buttons and users who prefer reduced motion.
 * Listening on the document means it keeps working after wire:navigate page changes.
 */
const RIPPLE_TARGETS = 'button, [data-flux-button], [data-flux-sidebar-item], [data-flux-navlist-item], [data-ripple]';
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

// No effects when the device asks for reduced motion, or the student turned on Calm mode (Settings → Appearance).
function effectsOff() {
    return reducedMotion.matches || document.documentElement.hasAttribute('data-calm');
}

document.addEventListener('pointerdown', (event) => {
    if (effectsOff() || event.button !== 0) {
        return;
    }

    const target = event.target.closest(RIPPLE_TARGETS);

    if (! target || target.disabled || target.closest('[data-no-ripple], [data-test="study-card"]')) {
        return;
    }

    if (getComputedStyle(target).position === 'static') {
        target.style.position = 'relative';
    }

    // Clipping layer, so the ripple stays inside the button's rounded corners without changing the button's overflow.
    const layer = document.createElement('span');
    layer.className = 'ripple-layer';
    layer.setAttribute('aria-hidden', 'true');

    const rect = target.getBoundingClientRect();
    const size = Math.max(rect.width, rect.height) * 2.2;
    const ripple = document.createElement('span');
    ripple.className = 'ripple';
    ripple.style.width = ripple.style.height = `${size}px`;
    ripple.style.left = `${event.clientX - rect.left - size / 2}px`;
    ripple.style.top = `${event.clientY - rect.top - size / 2}px`;

    layer.appendChild(ripple);
    target.appendChild(layer);
    ripple.addEventListener('animationend', () => layer.remove(), { once: true });
});

/*
 * Study-themed burst on click: tiny flashcards, check marks, sparkles and dots fly out from the click point and fade.
 * The pieces are drawn on a fixed overlay, so they can leave the button without being clipped.
 */
const BURST_PIECES = {
    card: { size: [18, 13], svg: '<svg viewBox="0 0 18 13" xmlns="http://www.w3.org/2000/svg"><rect x="0.5" y="0.5" width="17" height="12" rx="2.5" fill="#7f1d23"/><path d="M4.5 5h9M4.5 8.5h6" stroke="#fff" stroke-width="1.5" stroke-linecap="round"/></svg>' },
    paper: { size: [18, 13], svg: '<svg viewBox="0 0 18 13" xmlns="http://www.w3.org/2000/svg"><rect x="0.9" y="0.9" width="16.2" height="11.2" rx="2.2" fill="#fff" stroke="#7f1d23" stroke-width="1.8"/><path d="M4.5 5h9M4.5 8.5h6" stroke="#7f1d23" stroke-width="1.5" stroke-linecap="round"/></svg>' },
    check: { size: [15, 15], svg: '<svg viewBox="0 0 15 15" xmlns="http://www.w3.org/2000/svg"><circle cx="7.5" cy="7.5" r="7.5" fill="#16a34a"/><path d="M4.2 7.8l2.2 2.2 4.4-5" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>' },
    sparkle: { size: [14, 14], svg: '<svg viewBox="0 0 12 12" xmlns="http://www.w3.org/2000/svg"><path d="M6 0l1.3 4.7L12 6l-4.7 1.3L6 12 4.7 7.3 0 6l4.7-1.3z" fill="#e0247a"/></svg>' },
    star: { size: [15, 15], svg: '<svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M12 1.5l3.1 6.6 7.2.9-5.3 5 1.4 7.1L12 17.6l-6.4 3.5L7 14l-5.3-5 7.2-.9z" fill="#f5b301" stroke="#d48a00" stroke-width="1.2" stroke-linejoin="round"/></svg>' },
    dot: { size: [7, 7], svg: '<svg viewBox="0 0 6 6" xmlns="http://www.w3.org/2000/svg"><circle cx="3" cy="3" r="3" fill="#c06d73"/></svg>' },
};
const BURST_MIX = ['card', 'star', 'check', 'paper', 'sparkle', 'dot', 'card', 'star', 'sparkle', 'paper', 'check', 'dot'];
const BURST_TARGETS = 'button, [data-flux-button], [data-flux-sidebar-item], [data-flux-navlist-item], [data-ripple]';

function burst(x, y, count, { varied = false } = {}) {
    // Small bursts (clicks anywhere) pick random pieces and a random direction, so repeated clicks do not stack identical pieces.
    const firstPiece = varied ? Math.floor(Math.random() * BURST_MIX.length) : 0;
    const tilt = varied ? (Math.random() - 0.5) * 140 : 0;
    const layer = document.createElement('div');
    layer.className = 'burst-layer';
    layer.setAttribute('aria-hidden', 'true');
    document.body.appendChild(layer);

    const animations = [];

    for (let i = 0; i < count; i++) {
        const kind = BURST_PIECES[BURST_MIX[(firstPiece + i) % BURST_MIX.length]];
        const piece = document.createElement('span');
        piece.className = 'burst-piece';
        piece.innerHTML = kind.svg;
        piece.style.width = `${kind.size[0]}px`;
        piece.style.height = `${kind.size[1]}px`;
        piece.style.left = `${x - kind.size[0] / 2}px`;
        piece.style.top = `${y - kind.size[1] / 2}px`;
        layer.appendChild(piece);

        // Spread the pieces evenly around the click, favouring upward, with a little randomness.
        const spread = varied ? 110 : 300; // degrees the pieces fan out over
        const angle = (-90 + tilt + (i - (count - 1) / 2) * (spread / count) + (Math.random() - 0.5) * 24) * (Math.PI / 180);
        const distance = 58 + Math.random() * 40;
        const dx = Math.cos(angle) * distance;
        const dy = Math.sin(angle) * distance;
        const spin = (Math.random() < 0.5 ? -1 : 1) * (60 + Math.random() * 110);
        const peak = 1.35 + Math.random() * 0.2;

        // One smooth, continuous path: tossed out quickly, slowing down, then gently falling and fading.
        // The path is sampled into many small steps so there are no sudden changes of speed.
        animations.push(piece.animate(burstPath(dx, dy, spin, peak), {
            duration: 1050 + Math.random() * 250,
            delay: i * 14,
            easing: 'linear',
            fill: 'both',
        }).finished);
    }

    Promise.allSettled(animations).then(() => layer.remove());
}

const easeOutCubic = (t) => 1 - (1 - t) ** 3;
const easeOutBack = (t) => 1 + 2.2 * (t - 1) ** 3 + 1.2 * (t - 1) ** 2;

function burstPath(dx, dy, spin, peak) {
    const steps = 24;
    const gravity = 26; // px the piece sinks by the end, like it is falling back down
    const frames = [];

    for (let s = 0; s <= steps; s++) {
        const t = s / steps;
        const travel = easeOutCubic(t);
        const x = dx * travel;
        const y = dy * travel + gravity * t * t;
        const grow = easeOutBack(Math.min(1, t / 0.35)); // a soft pop with a small overshoot
        const scale = 0.35 + (peak - 0.35) * grow - 0.35 * Math.max(0, (t - 0.5) / 0.5);
        const opacity = t < 0.55 ? 1 : 1 - ((t - 0.55) / 0.45) ** 1.6;

        frames.push({
            transform: `translate(${x.toFixed(2)}px, ${y.toFixed(2)}px) rotate(${(spin * travel).toFixed(1)}deg) scale(${scale.toFixed(3)})`,
            opacity: Math.max(0, opacity),
        });
    }

    return frames;
}

document.addEventListener('pointerdown', (event) => {
    if (effectsOff() || event.button !== 0) {
        return;
    }

    const target = event.target.closest(BURST_TARGETS);

    if (! target || target.disabled || target.closest('[data-no-ripple], [data-test="study-card"]')) {
        return;
    }

    const isNavItem = target.matches('[data-flux-sidebar-item], [data-flux-navlist-item]');
    burst(event.clientX, event.clientY, isNavItem ? 7 : 12);
});

/*
 * Links and plain form submit buttons leave the page at once, which would cut the burst off.
 * Hold them back for a moment so the effect can play, then carry on (wire:navigate links still use Livewire's navigation).
 * Ctrl/Cmd/Shift-clicks, new-tab links, downloads, same-page #anchors and Livewire forms (wire:submit) are left alone.
 */
const LEAVE_DELAY_MS = 200; // long enough to see the burst start, short enough to feel instant (pages are prefetched on mouse down)
const hasWireAttribute = (element, prefix) => [...element.attributes].some((attribute) => attribute.name.startsWith(prefix));

// wire:navigate links go on mouse release (before "click"), so hold that release back too.
document.addEventListener('mouseup', (event) => {
    if (effectsOff() || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
        return;
    }

    const link = event.target.closest('a[href]');

    if (! link || ! hasWireAttribute(link, 'wire:navigate') || ! link.matches(BURST_TARGETS)
        || link.closest('[data-no-ripple]') || ! window.Livewire?.navigate) {
        return;
    }

    event.stopImmediatePropagation();

    if (link.dataset.leaving) {
        return;
    }

    link.dataset.leaving = '1'; // the "click" that follows sees this and does nothing more

    setTimeout(() => {
        delete link.dataset.leaving;
        window.Livewire.navigate(link.href);
    }, LEAVE_DELAY_MS);
}, true);

document.addEventListener('click', (event) => {
    if (effectsOff() || event.defaultPrevented || event.button !== 0
        || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
        return;
    }

    const link = event.target.closest('a[href]');

    if (link) {
        if (! link.matches(BURST_TARGETS) || link.closest('[data-no-ripple]') || link.matches('[data-open-login]')
            || (link.target && link.target !== '_self') || link.hasAttribute('download')) {
            return;
        }

        const url = new URL(link.href, window.location.href);
        const samePage = url.origin === window.location.origin && url.pathname === window.location.pathname && url.search === window.location.search;

        if (samePage && url.hash) {
            return;
        }

        event.preventDefault();
        event.stopImmediatePropagation(); // also stops wire:navigate's own click handler; we call it ourselves below

        if (link.dataset.leaving) {
            return;
        }

        link.dataset.leaving = '1';

        setTimeout(() => {
            delete link.dataset.leaving;

            if (hasWireAttribute(link, 'wire:navigate') && window.Livewire?.navigate) {
                window.Livewire.navigate(link.href);
            } else {
                window.location.assign(link.href);
            }
        }, LEAVE_DELAY_MS);

        return;
    }

    const submit = event.target.closest('button[type="submit"], button:not([type]), input[type="submit"]');
    const form = submit?.form;

    if (! form || submit.disabled || form.dataset.submitting || hasWireAttribute(form, 'wire:submit')
        || submit.closest('[data-no-ripple]') || ! form.checkValidity()) {
        return;
    }

    event.preventDefault();
    form.dataset.submitting = '1';

    setTimeout(() => {
        form.requestSubmit(submit);
        delete form.dataset.submitting;
    }, LEAVE_DELAY_MS);
}, true);

/*
 * Clicks anywhere else in the app get a small version of the button burst: 2 random pieces instead of 12.
 * Buttons and links already get the full burst above, and text fields, dropdowns and the study
 * flashcard are skipped so typing and swiping stay undisturbed.
 */
const CLICK_SKIP = [
    BURST_TARGETS,
    'a[href]',
    'input', 'textarea', 'select', 'option', 'label',
    '[contenteditable=""]', '[contenteditable="true"]',
    '[data-flux-control]', 'ui-select', 'ui-combobox',
    '[data-test="study-card"]', '[data-no-click-effect]',
].join(', ');

document.addEventListener('pointerdown', (event) => {
    if (effectsOff() || event.button !== 0 || ! event.isPrimary) {
        return;
    }

    if (event.target instanceof Element && event.target.closest(CLICK_SKIP)) {
        return;
    }

    burst(event.clientX, event.clientY, 2, { varied: true });
});

/*
 * ---------- Eye comfort (Settings → Appearance) ----------
 * Saved on this device (localStorage), applied to <html> as data attributes:
 *   data-warm  → warm screen tint (less blue light)          data-calm → no animations or click effects
 *   data-text  → "large" / "larger" text                      breaks    → study break reminders on/off
 * partials/head.blade.php applies them before the page paints, so there is no flash.
 */
const COMFORT_KEY = 'acadecards.comfort';
const COMFORT_DEFAULTS = { warm: false, calm: false, text: 'normal', breaks: true, breakMinutes: 25 };

function readComfort() {
    try {
        return { ...COMFORT_DEFAULTS, ...JSON.parse(localStorage.getItem(COMFORT_KEY) || '{}') };
    } catch {
        return { ...COMFORT_DEFAULTS };
    }
}

function applyComfort(settings = readComfort()) {
    const root = document.documentElement;
    root.toggleAttribute('data-warm', !! settings.warm);
    root.toggleAttribute('data-calm', !! settings.calm);

    if (settings.text === 'large' || settings.text === 'larger') {
        root.setAttribute('data-text', settings.text);
    } else {
        root.removeAttribute('data-text');
    }
}

function saveComfort(settings) {
    const clean = { ...COMFORT_DEFAULTS, ...settings };
    localStorage.setItem(COMFORT_KEY, JSON.stringify(clean));
    applyComfort(clean);
}

applyComfort();
document.addEventListener('livewire:navigated', () => applyComfort());

// Alpine component for the Eye comfort form on the Appearance settings page.
document.addEventListener('alpine:init', () => {
    window.Alpine.data('comfortSettings', () => ({
        ...readComfort(),
        breakMinutes: String(readComfort().breakMinutes), // the radio buttons hold text values
        init() {
            this.$watch('warm', () => this.save());
            this.$watch('calm', () => this.save());
            this.$watch('text', () => this.save());
            this.$watch('breaks', () => this.save());
            this.$watch('breakMinutes', () => this.save());
        },
        save() {
            saveComfort({
                warm: this.warm,
                calm: this.calm,
                text: this.text,
                breaks: this.breaks,
                breakMinutes: Number(this.breakMinutes) || COMFORT_DEFAULTS.breakMinutes,
            });
        },
    }));
});

/*
 * ---------- Study break reminders (20-20-20 rule) ----------
 * Time is counted only while a study page is open and visible. After the chosen number of minutes,
 * the reminder on the study page appears (partials/break-reminder.blade.php). "Rest my eyes" runs a
 * 20-second countdown and starts a new round; "Remind me later" waits 5 more minutes.
 */
const STUDY_TIME_KEY = 'acadecards.studySeconds';
const TICK_SECONDS = 5;
let restTimer = null;

const studySeconds = () => Number(sessionStorage.getItem(STUDY_TIME_KEY)) || 0;
const setStudySeconds = (seconds) => sessionStorage.setItem(STUDY_TIME_KEY, String(Math.max(0, Math.round(seconds))));

function showBreakReminder(reminder) {
    if (reminder.hidden) {
        reminder.hidden = false;
        reminder.querySelector('[data-break-step="ask"]').hidden = false;
        reminder.querySelector('[data-break-step="rest"]').hidden = true;
        reminder.querySelector('[data-break-action="rest"]')?.focus({ preventScroll: true });
    }
}

setInterval(() => {
    const reminder = document.querySelector('[data-break-reminder]');
    const settings = readComfort();

    if (! reminder || ! settings.breaks || document.visibilityState !== 'visible' || restTimer) {
        return;
    }

    setStudySeconds(studySeconds() + TICK_SECONDS);

    if (studySeconds() >= settings.breakMinutes * 60) {
        showBreakReminder(reminder);
    }
}, TICK_SECONDS * 1000);

document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-break-action]');
    const reminder = button?.closest('[data-break-reminder]');

    if (! reminder) {
        return;
    }

    const action = button.dataset.breakAction;

    if (action === 'later') {
        setStudySeconds(readComfort().breakMinutes * 60 - 5 * 60);
        reminder.hidden = true;
    } else if (action === 'rest') {
        reminder.querySelector('[data-break-step="ask"]').hidden = true;
        reminder.querySelector('[data-break-step="rest"]').hidden = false;
        const counter = reminder.querySelector('[data-break-countdown]');
        let left = 20;
        counter.textContent = left;

        clearInterval(restTimer);
        restTimer = setInterval(() => {
            left -= 1;
            counter.textContent = Math.max(0, left);

            if (left <= 0) {
                clearInterval(restTimer);
                restTimer = null;
                setStudySeconds(0);
                reminder.hidden = true;
            }
        }, 1000);
    } else if (action === 'done') {
        clearInterval(restTimer);
        restTimer = null;
        setStudySeconds(0);
        reminder.hidden = true;
    }
});

/*
 * Stay signed in: a page left open after its session ended (error 419) reloads quietly
 * instead of asking "This page has expired". The "remember me" cookie from sign-in
 * signs the user back in on the reload. Ordinary form posts are handled in bootstrap/app.php.
 * If a reload just happened and it still fails (cookies blocked?), Livewire's own prompt shows.
 */
document.addEventListener('livewire:init', () => {
    window.Livewire.interceptRequest(({ onError }) => {
        onError(({ response, preventDefault }) => {
            // Too many requests (the site-wide rate limit): a calm toast instead of an error window.
            if (response?.status === 429) {
                preventDefault();
                const wait = Number(response.headers?.get?.('Retry-After')) || 60;
                window.Flux?.toast?.({ variant: 'danger', text: `You are going too fast. Wait ${wait} seconds and try again.` });

                return;
            }

            if (response?.status !== 419) {
                return;
            }

            const last = Number(sessionStorage.getItem('acadecards:expired-reload') || 0);

            if (Date.now() - last < 15000) {
                return;
            }

            preventDefault();
            sessionStorage.setItem('acadecards:expired-reload', String(Date.now()));
            window.location.reload();
        });
    });
});

/*
 * ---------- Inspiration feed (pages/⚡inspiration) ----------
 * Reels-style feed using the browser's own scrolling with snap points (like Instagram): fingers and
 * trackpads move the reel directly, with real momentum, and every swipe lands on exactly one reel.
 * The browser runs the scrolling (and the parallax in app.css), so it stays smooth.
 * - Endless: the items are shuffled into rounds and more reels are added before you reach the end
 *   (never the same item twice in a row). Reels far off screen are skipped by the browser
 *   (content-visibility), so a long scroll stays light.
 * - Mouse wheel / trackpad: one flick = one reel (smooth browser scroll). Arrow keys and buttons too.
 * - Double-tap or double-click likes (saved on this device);
 *   share; auto-play with a progress bar.
 */
const REEL_LIKES_KEY = 'acadecards.inspire.liked';
const REEL_AUTOPLAY_MS = 9000;

function shuffled(list) {
    const copy = [...list];
    for (let i = copy.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        [copy[i], copy[j]] = [copy[j], copy[i]];
    }
    return copy;
}

function readLikes() {
    try {
        const likes = JSON.parse(localStorage.getItem(REEL_LIKES_KEY) || '[]');
        return Array.isArray(likes) ? likes : [];
    } catch {
        return [];
    }
}

document.addEventListener('alpine:init', () => {
    window.Alpine.data('reelFeed', (items, firstIds = []) => ({
        items,
        firstIds,
        tab: 'all',
        sequence: [],   // item indexes in the order they are shown; grows as you scroll
        rendered: 0,    // how many reels are in the page
        pos: 0,         // the reel on screen
        liked: readLikes(),
        burst: null,
        autoplay: false,
        timer: null,
        lastTap: { at: 0, n: -1 },
        frame: null,
        lastWheel: 0,
        wheelTotal: 0,
        wheelLocked: false,

        init() {
            this.reset();
            this.$watch('liked', (likes) => localStorage.setItem(REEL_LIKES_KEY, JSON.stringify(likes)));
            this.onKey = (e) => this.key(e);
            window.addEventListener('keydown', this.onKey);
            this.onVisibility = () => this.restartTimer();
            document.addEventListener('visibilitychange', this.onVisibility);
        },
        destroy() {
            window.removeEventListener('keydown', this.onKey);
            document.removeEventListener('visibilitychange', this.onVisibility);
            clearTimeout(this.timer);
        },

        get calm() {
            return document.documentElement.hasAttribute('data-calm') || window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        },
        get pool() {
            const all = this.items.map((_, i) => i);
            if (this.tab === 'liked') return all.filter((i) => this.liked.includes(this.items[i].id));
            if (this.tab === 'all') return all;
            return all.filter((i) => this.items[i].kind === this.tab);
        },
        get empty() {
            return this.pool.length === 0;
        },
        get reels() {
            return this.sequence.slice(0, this.rendered).map((i, n) => ({ n, item: this.items[i] }));
        },
        get current() {
            return this.empty ? null : this.items[this.sequence[this.pos]];
        },
        // The reels next to the current one (for the background glow).
        get near() {
            return this.reels.filter((r) => Math.abs(r.n - this.pos) <= 1);
        },

        // Make sure the sequence reaches index n, adding shuffled rounds as needed.
        fill(n) {
            const pool = this.pool;
            if (pool.length === 0) return;
            while (this.sequence.length <= n) {
                const round = shuffled(pool);
                if (round.length > 1 && round[0] === this.sequence[this.sequence.length - 1]) {
                    round.push(round.shift()); // never the same one twice in a row
                }
                this.sequence.push(...round);
            }
        },
        reset() {
            const pool = this.pool;
            // "For you" opens with today's verse and quote, then everything else shuffled.
            const first = this.tab === 'all'
                ? this.firstIds.map((id) => this.items.findIndex((it) => it.id === id)).filter((i) => i >= 0)
                : [];
            this.sequence = [...first, ...shuffled(pool.filter((i) => ! first.includes(i)))];
            this.pos = 0;
            this.rendered = 0;
            this.grow();
            this.$nextTick(() => this.$refs.feed?.scrollTo({ top: 0, behavior: 'instant' }));
            this.restartTimer();
        },
        // Keep a few reels ready below the current one.
        grow() {
            if (this.empty) return;
            const want = this.pos + 6;
            this.fill(want);
            if (this.rendered < want) this.rendered = want;
        },
        show(tab) {
            if (this.tab === tab) return;
            this.tab = tab;
            this.reset();
        },

        onScroll() {
            if (this.frame) return;
            this.frame = requestAnimationFrame(() => {
                this.frame = null;
                const feed = this.$refs.feed;
                const pos = Math.round(feed.scrollTop / Math.max(1, feed.clientHeight));
                if (pos !== this.pos) {
                    this.pos = pos;
                    this.grow();
                    this.restartTimer();
                }
            });
        },
        go(step) {
            const feed = this.$refs.feed;
            if (this.empty || ! feed) return;
            const target = Math.max(0, this.pos + step);
            this.fill(target + 6);
            if (this.rendered < target + 6) this.rendered = target + 6;
            this.$nextTick(() => feed.scrollTo({ top: target * feed.clientHeight, behavior: this.calm ? 'instant' : 'smooth' }));
        },

        // Mouse wheels and trackpads: one flick = one reel, scrolled smoothly by the browser.
        // (Left to itself, a snapping container can bounce back after a small wheel step.)
        // The rest of a flick, and a trackpad's momentum, are ignored until the wheel goes quiet.
        wheel(e) {
            if (this.empty || Math.abs(e.deltaY) < Math.abs(e.deltaX)) return;
            e.preventDefault();
            const now = Date.now();
            const gap = now - this.lastWheel;
            this.lastWheel = now;
            if (this.wheelLocked) return;
            if (gap > 200) this.wheelTotal = 0;
            this.wheelTotal += e.deltaMode === 1 ? e.deltaY * 40 : e.deltaY;
            if (Math.abs(this.wheelTotal) >= 30) {
                const step = this.wheelTotal > 0 ? 1 : -1;
                this.wheelTotal = 0;
                if (step < 0 && this.pos === 0) return;
                this.go(step);
                this.wheelLocked = true;
                this.unlockWheelWhenQuiet();
            }
        },
        unlockWheelWhenQuiet() {
            setTimeout(() => {
                if (Date.now() - this.lastWheel >= 160) {
                    this.wheelLocked = false;
                } else {
                    this.unlockWheelWhenQuiet();
                }
            }, 80);
        },

        key(e) {
            if (e.target.closest('input, textarea, [contenteditable]')) return;
            if (['ArrowDown', 'PageDown', 'j'].includes(e.key) || (e.key === ' ' && ! e.target.closest('button'))) {
                e.preventDefault();
                this.go(1);
            } else if (['ArrowUp', 'PageUp', 'k'].includes(e.key)) {
                e.preventDefault();
                this.go(-1);
            } else if (e.key === 'l' && this.current) {
                this.toggleLike(this.current.id);
            }
        },

        isLiked(id) {
            return this.liked.includes(id);
        },
        toggleLike(id) {
            this.liked = this.isLiked(id) ? this.liked.filter((x) => x !== id) : [...this.liked, id];
        },
        // Double-tap (touch) or double-click (mouse) a reel to like it, with a big heart.
        tap(reel) {
            const now = Date.now();
            if (now - this.lastTap.at < 320 && this.lastTap.n === reel.n) {
                if (! this.isLiked(reel.item.id)) this.toggleLike(reel.item.id);
                this.burst = reel.n;
                setTimeout(() => { if (this.burst === reel.n) this.burst = null; }, 900);
                this.lastTap = { at: 0, n: -1 };
                return;
            }
            this.lastTap = { at: now, n: reel.n };
        },

        toggleAutoplay() {
            this.autoplay = ! this.autoplay;
            this.restartTimer();
        },
        restartTimer() {
            clearTimeout(this.timer);
            if (this.autoplay && ! document.hidden && ! this.empty) {
                this.timer = setTimeout(() => this.go(1), REEL_AUTOPLAY_MS);
            }
        },

        async share(item, messages) {
            const text = `“${item.text}” — ${item.source}`;
            try {
                if (navigator.share) {
                    await navigator.share({ text });
                    return;
                }
                await navigator.clipboard.writeText(text);
                window.Flux?.toast({ variant: 'success', text: messages.copied });
            } catch (e) {
                if (e?.name !== 'AbortError') window.Flux?.toast({ variant: 'danger', text: messages.failed });
            }
        },
    }));
});

/*
 * ---------- Page changes ----------
 * Moving between pages is animated by the browser's View Transitions (wire:transition.navigate on
 * the main area, styles in app.css "Page changes"). Browsers without them, and the first page load,
 * get a simple fade-up of the main area instead. Calm mode / reduced motion: no animation.
 */
let firstPage = true;

// Livewire skips the page animation while any popover is open, and hovering a sidebar link opens
// Flux's (invisible) tooltip. Close tooltips and menus as soon as a page change starts.
document.addEventListener('livewire:navigate', () => {
    document.querySelectorAll(':popover-open').forEach((popover) => {
        try {
            popover.hidePopover();
        } catch {
            // already closing
        }
    });
});

document.addEventListener('livewire:navigated', () => {
    const main = document.getElementById('main-content');
    const supported = typeof document.startViewTransition === 'function';

    if (main && (firstPage || ! supported) && ! effectsOff()) {
        main.classList.remove('page-enter');
        void main.offsetWidth; // restart the animation
        main.classList.add('page-enter');
        main.addEventListener('animationend', () => main.classList.remove('page-enter'), { once: true });
    }

    firstPage = false;
});

/*
 * Toast countdown bar across page changes. The toasts are kept while you move around the site
 * (@persist), but moving them into the new page restarts the bar's CSS animation, so it ran
 * from full again while Flux's own 5-second timer kept going. Remember how far each bar had
 * run before the page changes, and continue from there afterwards.
 */
document.addEventListener('livewire:navigating', () => {
    document.querySelectorAll('.toast-timer').forEach((bar) => {
        const run = bar.getAnimations()[0];

        if (run && typeof run.currentTime === 'number') {
            bar.dataset.elapsed = String(Math.round(run.currentTime));
        }
    });
});

document.addEventListener('livewire:navigated', () => {
    document.querySelectorAll('.toast-timer[data-elapsed]').forEach((bar) => {
        bar.style.animationDelay = `-${bar.dataset.elapsed}ms`;
        // Its entrance already played: don't replay it on every page.
        bar.closest('[data-flux-toast-dialog]')?.classList.add('toast-settled');
    });
});
