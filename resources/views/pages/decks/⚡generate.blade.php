<?php

use App\Enums\QuestionStyle;
use App\Livewire\Forms\CardForm;
use App\Models\Deck;
use App\Services\Ai\CardGenerationException;
use App\Services\Ai\CardGenerator;
use App\Services\Ai\GenerationLimiter;
use App\Services\Ai\GenerationOptions;
use App\Services\Ai\SourceDocument;
use App\Services\Ai\UploadPreviews;
use App\Support\ActionLimit;
use App\Support\PhpIni;
use App\Support\Quota;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

new class extends Component {
    use WithFileUploads;

    /**
     * The deck whose page we came from (the default target).
     */
    #[Locked]
    public Deck $deck;

    /**
     * The files picked so far (they are added to, not replaced, each time the user picks more).
     *
     * @var list<TemporaryUploadedFile>
     */
    public array $uploads = [];

    /**
     * Bound to the file input; moved into $uploads as soon as it changes.
     *
     * @var array<int, TemporaryUploadedFile>|TemporaryUploadedFile|null
     */
    public $newUploads = [];

    /**
     * Which picked file is open in the preview window, if any.
     */
    public ?int $previewIndex = null;

    private const PREVIEW_TEXT_CHARACTERS = 20_000;

    /**
     * How many cards to make. Empty (null) = as many as the files support.
     *
     * Not typed as ?int on purpose: the browser can send "2.5" or "1e" from a number
     * field, which would crash a typed property; validation rejects it instead.
     *
     * @var int|string|null
     */
    public $count = null;

    public string $style = QuestionStyle::QuestionAnswer->value;

    /**
     * Where the cards go: "existing" (pick a deck) or "new" (create one on save).
     */
    public string $target = 'existing';

    /**
     * Untyped for the same reason as $count: bad input fails validation instead of crashing.
     *
     * @var int|string|null
     */
    public $targetDeckId = null;

    public string $newDeckTitle = '';

    /**
     * Generated cards awaiting review. Nothing is saved until save() is called.
     *
     * @var list<array{front: string, back: string, selected: bool}>
     */
    public array $cards = [];

    public ?string $errorMessage = null;

    /**
     * What kind of problem $errorMessage is, for its look: limit (quota or daily cap used up),
     * busy (Google overloaded or too slow) or error (anything else).
     */
    public string $errorKind = 'error';

    public function mount(Deck $deck): void
    {
        $this->authorize('update', $deck);

        $this->deck = $deck;
        $this->targetDeckId = $deck->id;
    }

    /**
     * The user's decks, for the "target deck" picker.
     *
     * @return Collection<int, Deck>
     */
    #[Computed]
    public function decks(): Collection
    {
        return Auth::user()->decks()->orderBy('title')->get(['id', 'title']);
    }

    #[Computed]
    public function available(): bool
    {
        return app(CardGenerator::class)->isAvailable();
    }

    /**
     * Generations left today, or null when there is no daily limit.
     */
    #[Computed]
    public function remaining(): ?int
    {
        return app(GenerationLimiter::class)->remaining(Auth::user());
    }

    #[Computed]
    public function selectedCount(): int
    {
        return count(array_filter($this->cards, fn (array $card): bool => (bool) $card['selected']));
    }

    /**
     * Validation for the upload form. The target deck must be one of the user's own decks.
     *
     * @return array<string, array<int, mixed>>
     */
    protected function uploadRules(): array
    {
        return [
            'uploads' => ['required', 'array', 'max:'.SourceDocument::MAX_FILES],
            'uploads.*' => self::fileRules(),
            'count' => ['nullable', 'integer', 'min:'.GenerationOptions::MIN_CARDS],
            'style' => ['required', Rule::enum(QuestionStyle::class)],
            ...$this->targetRules(),
        ];
    }

    /**
     * Rules for one uploaded file.
     *
     * @return list<string>
     */
    protected static function fileRules(): array
    {
        return ['file', 'max:'.SourceDocument::MAX_KILOBYTES, 'extensions:'.implode(',', SourceDocument::EXTENSIONS)];
    }

    /**
     * Each time the user picks files, check them one by one and add the good ones
     * to the list. Bad files are deleted straight away with a message naming them.
     */
    public function updatedNewUploads(): void
    {
        $picked = array_values(array_filter(
            is_array($this->newUploads) ? $this->newUploads : [$this->newUploads],
            fn ($file): bool => $file instanceof TemporaryUploadedFile,
        ));
        $this->newUploads = [];
        $this->resetErrorBag('uploads');

        $problems = [];

        foreach ($picked as $file) {
            $name = $file->getClientOriginalName();

            if (count($this->uploads) >= SourceDocument::MAX_FILES) {
                $file->delete();
                $problems[] = __('":name" was not added: you can add up to :max files.', ['name' => $name, 'max' => SourceDocument::MAX_FILES]);

                continue;
            }

            $validator = Validator::make(['file' => $file], ['file' => self::fileRules()], $this->fileMessages());

            if ($validator->fails()) {
                $file->delete();
                $problems[] = '"'.$name.'": '.$validator->errors()->first('file');

                continue;
            }

            $this->uploads[] = $file;
            UploadPreviews::allow($file);
        }

        foreach ($problems as $problem) {
            $this->addError('uploads', $problem);
        }
    }

    /**
     * The real per-file limit: 10 MB, or less if the server's PHP upload limit is lower
     * (files over PHP's limit never reach the app, so promising 10 MB would be wrong).
     */
    #[Computed]
    public function maxFileMegabytes(): float
    {
        $bytes = SourceDocument::MAX_KILOBYTES * 1024;
        $php = PhpIni::maxUploadBytes();

        return round(($php > 0 ? min($bytes, $php) : $bytes) / 1024 / 1024, 1);
    }

    /**
     * "850 KB" / "3.2 MB" (no intl extension needed).
     */
    public function humanSize(int $bytes): string
    {
        return $bytes >= 1024 * 1024
            ? round($bytes / 1024 / 1024, 1).' MB'
            : max(1, (int) round($bytes / 1024)).' KB';
    }

    /**
     * Remove one picked file. (Not named "removeUpload": Livewire's JavaScript
     * reserves upload / uploadMultiple / removeUpload / cancelUpload for itself.)
     */
    public function removeFile(int $index): void
    {
        $file = $this->uploads[$index] ?? null;

        if ($file instanceof TemporaryUploadedFile) {
            UploadPreviews::revoke($file);
            $file->delete();
        }

        unset($this->uploads[$index]);
        $this->uploads = array_values($this->uploads);
        $this->resetErrorBag('uploads');
        $this->closePreview();
    }

    /**
     * Show one of the picked files in the preview window.
     */
    public function openPreview(int $index): void
    {
        if (! isset($this->uploads[$index])) {
            return;
        }

        $this->previewIndex = $index;
        unset($this->previewText);

        Flux::modal('file-preview')->show();
    }

    public function closePreview(): void
    {
        $this->previewIndex = null;
        unset($this->previewText);
    }

    #[Computed]
    public function previewFile(): ?TemporaryUploadedFile
    {
        $file = $this->previewIndex === null ? null : ($this->uploads[$this->previewIndex] ?? null);

        return $file instanceof TemporaryUploadedFile ? $file : null;
    }

    /**
     * The text of a TXT/DOCX file being previewed (the same text the AI gets),
     * cut short for display. Null when it can't be read.
     */
    #[Computed]
    public function previewText(): ?string
    {
        $file = $this->previewFile;

        if ($file === null || UploadPreviews::kind($file) !== 'text') {
            return null;
        }

        try {
            $text = (string) SourceDocument::fromUpload($file)->text;
        } catch (CardGenerationException) {
            return null;
        }

        return mb_strlen($text) > self::PREVIEW_TEXT_CHARACTERS
            ? mb_substr($text, 0, self::PREVIEW_TEXT_CHARACTERS)."\n\n…"
            : $text;
    }

    /**
     * @return array<string, string>
     */
    protected function fileMessages(): array
    {
        return [
            'file.max' => __('Each file must be 10 MB or smaller.'),
            'file.extensions' => __('Please upload PDF, JPG, PNG, WEBP, TXT or DOCX files.'),
            'file.file' => __('The file did not upload. Please try again.'),
        ];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function targetRules(): array
    {
        return [
            'target' => ['required', Rule::in(['existing', 'new'])],
            'targetDeckId' => ['exclude_unless:target,existing', 'required', 'integer', Rule::exists('decks', 'id')->where('user_id', Auth::id())->whereNull('deleted_at')],
            'newDeckTitle' => ['exclude_unless:target,new', 'required', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        $names = [];

        foreach ($this->uploads as $index => $file) {
            $names['uploads.'.$index] = '"'.$file->getClientOriginalName().'"';
        }

        return [
            'uploads' => __('files'),
            ...$names,
            'count' => __('number of cards'),
            'style' => __('question style'),
            'targetDeckId' => __('reviewer'),
            'newDeckTitle' => __('new reviewer title'),
            'cards.*.front' => __('question'),
            'cards.*.back' => __('answer'),
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'uploads.required' => __('Please add at least one file.'),
            'uploads.max' => __('You can add up to :max files.', ['max' => SourceDocument::MAX_FILES]),
            'uploads.*.max' => __(':attribute must be 10 MB or smaller.'),
            'uploads.*.extensions' => __(':attribute is not a PDF, JPG, PNG, WEBP, TXT or DOCX file.'),
        ];
    }

    /**
     * Step 1 → 2: send the file to the AI and show the cards for review.
     */
    public function generate(CardGenerator $generator, GenerationLimiter $limiter): void
    {
        $this->authorize('update', $this->deck);
        $this->errorMessage = null;
        $this->errorKind = 'error';

        $this->validate($this->uploadRules());

        $user = Auth::user();

        // Files are deleted once they've been sent to the AI. If we stop before
        // sending (a file we can't read, too big together), keep them so the user
        // can remove the problem file instead of picking everything again.
        $keepFiles = false;

        try {
            if (! $generator->isAvailable()) {
                throw CardGenerationException::notConfigured();
            }

            if ($limiter->tooMany($user)) {
                $this->errorKind = 'limit';
                $this->errorMessage = __('You have used all :max AI generations for today. You can generate again in :time.', [
                    'max' => $limiter->maxPerDay(),
                    'time' => now()->addSeconds($limiter->availableIn($user))->diffForHumans(syntax: \Carbon\CarbonInterface::DIFF_ABSOLUTE),
                ]);
                $keepFiles = true;

                return;
            }

            $limiter->hit($user);
            // The generator stops itself within its time budget; leave PHP some headroom
            // on top so it never kills the request (that shows a blank error page).
            @set_time_limit((int) config('services.gemini.total_timeout', 540) + 60);

            $cards = $generator->generate(array_values($this->uploads), new GenerationOptions(filled($this->count) ? (int) $this->count : null, QuestionStyle::from($this->style)));

            $this->cards = array_map(fn (array $card): array => [...$card, 'selected' => true], $cards);
        } catch (CardGenerationException $e) {
            $this->errorMessage = $e->getMessage();
            $this->errorKind = match ($e->reason) {
                CardGenerationException::PROVIDER_BUSY => 'limit',
                CardGenerationException::PROVIDER_OVERLOADED, CardGenerationException::TIMED_OUT => 'busy',
                default => 'error',
            };

            $notSent = in_array($e->reason, [CardGenerationException::UNREADABLE_FILE, CardGenerationException::TOO_LARGE, CardGenerationException::NOT_CONFIGURED], true);
            $keepFiles = $notSent;

            // Nothing was sent, or Google was overloaded and did no work: don't charge the daily limit.
            if ($notSent || $e->reason === CardGenerationException::PROVIDER_OVERLOADED) {
                $limiter->refund($user);
            }
        } finally {
            // Never keep the user's files once they've been used: remove the temporary uploads.
            if (! $keepFiles) {
                $this->discardUploads();
            }

            unset($this->remaining);
        }
    }

    public function removeCard(int $index): void
    {
        unset($this->cards[$index]);
        $this->cards = array_values($this->cards);
    }

    /**
     * Back to the upload form, throwing away the generated cards.
     */
    public function startOver(): void
    {
        $this->reset('cards', 'errorMessage');
        $this->resetValidation();
    }

    /**
     * Step 3: save the ticked cards into the chosen (or a new) deck.
     */
    public function save(): void
    {
        $this->authorize('update', $this->deck);
        $this->errorMessage = null;

        $this->validate([
            ...$this->targetRules(),
            'cards' => ['array', 'max:'.GenerationOptions::SAFETY_MAX_CARDS],
            'cards.*.selected' => ['boolean'],
            'cards.*.front' => ['exclude_if:cards.*.selected,false', 'required', 'string', 'max:'.CardForm::SIDE_MAX_LENGTH],
            'cards.*.back' => ['exclude_if:cards.*.selected,false', 'required', 'string', 'max:'.CardForm::SIDE_MAX_LENGTH],
        ]);

        $cards = collect($this->cards)
            ->filter(fn (array $card): bool => (bool) $card['selected'])
            ->map(fn (array $card): array => ['front' => trim($card['front']), 'back' => trim($card['back'])])
            ->values()
            ->all();

        if ($cards === []) {
            $this->errorKind = 'error';
            $this->errorMessage = __('Select at least one card to add.');

            return;
        }

        $user = Auth::user();

        // Too fast, or the account is full: say so above the cards and keep them, so nothing is lost.
        try {
            ActionLimit::hit('save-generated', 'cards');

            if ($this->target === 'new') {
                Quota::ensureCanAddReviewer($user, 'cards');
            }

            Quota::ensureCanAddCards($user, count($cards), 'cards');
        } catch (ValidationException $e) {
            $this->errorKind = 'error';
            $this->errorMessage = collect($e->errors())->flatten()->first();

            return;
        }

        $target = $this->target === 'new'
            ? $user->decks()->create(['title' => trim($this->newDeckTitle)])
            : $user->decks()->findOrFail((int) $this->targetDeckId);

        $this->authorize('update', $target);

        $added = $target->addCards($cards);

        Flux::toast(variant: 'success', text: trans_choice(':count card added to ":reviewer".|:count cards added to ":reviewer".', $added, ['reviewer' => $target->title]));

        $this->redirectRoute('decks.show', $target, navigate: true);
    }

    private function discardUploads(): void
    {
        foreach ($this->uploads as $file) {
            if ($file instanceof TemporaryUploadedFile) {
                UploadPreviews::revoke($file);
                $file->delete();
            }
        }

        $this->uploads = [];
        $this->newUploads = [];
        $this->closePreview();
    }

    public function render()
    {
        return $this->view()->title(__('Generate cards: :title', ['title' => $this->deck->title]));
    }
}; ?>

<div class="mx-auto flex w-full max-w-3xl flex-col gap-6">
    <div>
        <flux:breadcrumbs class="mb-4">
            <flux:breadcrumbs.item :href="route('dashboard')" wire:navigate>{{ __('My Reviewers') }}</flux:breadcrumbs.item>
            <flux:breadcrumbs.item :href="route('decks.show', $deck)" wire:navigate>{{ $deck->title }}</flux:breadcrumbs.item>
            <flux:breadcrumbs.item>{{ __('Generate with AI') }}</flux:breadcrumbs.item>
        </flux:breadcrumbs>

        <p class="text-xs font-semibold tracking-[0.18em] text-brand-500 uppercase dark:text-brand-300">{{ __('AI helper') }}</p>
        <h1 class="mt-2 font-serif text-4xl font-medium tracking-tight text-zinc-900 dark:text-white">{{ __('Generate cards with AI') }}</h1>
        <p class="mt-1 text-zinc-500 dark:text-zinc-400">{{ __('Upload notes, PDFs or photos of pages, and AI will write flashcards from them.') }}</p>
    </div>

    @if ($errorMessage)
        @php
            $alert = match ($errorKind) {
                'limit' => ['title' => __('AI limit reached for now'), 'icon' => 'clock', 'box' => 'border-amber-200 bg-white dark:border-amber-400/25 dark:bg-zinc-900', 'accent' => 'bg-amber-400', 'chip' => 'bg-amber-400/15 text-amber-700 ring-amber-400/10 dark:text-amber-300', 'title_class' => 'text-amber-800 dark:text-amber-200'],
                'busy' => ['title' => __('The AI is busy'), 'icon' => 'arrow-path', 'box' => 'border-amber-200 bg-white dark:border-amber-400/25 dark:bg-zinc-900', 'accent' => 'bg-amber-400', 'chip' => 'bg-amber-400/15 text-amber-700 ring-amber-400/10 dark:text-amber-300', 'title_class' => 'text-amber-800 dark:text-amber-200'],
                default => ['title' => __('Something went wrong'), 'icon' => 'exclamation-triangle', 'box' => 'border-red-200 bg-white dark:border-red-500/25 dark:bg-zinc-900', 'accent' => 'bg-red-500', 'chip' => 'bg-red-500/10 text-red-600 ring-red-500/10 dark:text-red-300', 'title_class' => 'text-red-700 dark:text-red-200'],
            };
        @endphp

        {{-- Closes itself after 5 s (when the countdown bar runs out); hovering or focusing it pauses the countdown. --}}
        <div
            wire:key="generate-error-{{ md5($errorKind.$errorMessage) }}"
            x-data="{ open: true }"
            x-show="open"
            x-transition:enter="transition duration-300 ease-out"
            x-transition:enter-start="opacity-0 -translate-y-2"
            x-transition:leave="transition duration-300 ease-in"
            x-transition:leave-end="opacity-0 -translate-y-2"
            role="alert"
            class="group/alert relative overflow-hidden rounded-2xl border shadow-lg shadow-zinc-900/5 {{ $alert['box'] }}"
            data-test="generate-error"
            data-kind="{{ $errorKind }}"
        >
            <span class="absolute inset-y-0 start-0 w-1 {{ $alert['accent'] }}" aria-hidden="true"></span>

            <div class="flex items-start gap-3.5 py-4 ps-5 pe-3">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-full ring-4 {{ $alert['chip'] }}" aria-hidden="true">
                    <flux:icon :name="$alert['icon']" variant="mini" class="size-5" />
                </span>

                <div class="min-w-0 flex-1 self-center">
                    <p class="font-semibold {{ $alert['title_class'] }}">{{ $alert['title'] }}</p>
                    <p class="mt-0.5 text-sm leading-relaxed text-zinc-600 dark:text-zinc-300">{{ $errorMessage }}</p>
                </div>

                <flux:button size="sm" variant="ghost" icon="x-mark" x-on:click="open = false" :aria-label="__('Close message')" class="shrink-0 text-zinc-400!" />
            </div>

            <span class="absolute inset-x-0 bottom-0 h-0.5 bg-zinc-100 dark:bg-zinc-800" aria-hidden="true">
                <span class="anim-alert-countdown block h-full {{ $alert['accent'] }}" x-on:animationend="open = false"></span>
            </span>
        </div>
    @endif

    @if (! $this->available)
        <x-notice tone="warning" icon="wrench-screwdriver" :title="__('AI generation is not set up')">
            {{ __('Add a GEMINI_API_KEY to the server environment to enable it.') }}
        </x-notice>
    @elseif ($cards === [])
        {{-- Preview of a picked file --}}
        <flux:modal name="file-preview" class="w-full md:max-w-4xl" wire:close="closePreview">
            @if ($file = $this->previewFile)
                @php
                    $kind = UploadPreviews::kind($file);
                @endphp
                <div class="space-y-4" data-test="file-preview">
                    <div class="pe-8">
                        <flux:heading size="lg" class="truncate">{{ $file->getClientOriginalName() }}</flux:heading>
                        <flux:text size="sm">{{ $this->humanSize((int) $file->getSize()) }}</flux:text>
                    </div>

                    @if ($kind === 'image')
                        <img
                            src="{{ route('ai-uploads.preview', $file->getFilename()) }}"
                            alt="{{ $file->getClientOriginalName() }}"
                            class="mx-auto max-h-[75vh] w-auto rounded-lg object-contain"
                        />
                    @elseif ($kind === 'pdf')
                        <iframe
                            src="{{ route('ai-uploads.preview', $file->getFilename()) }}"
                            title="{{ $file->getClientOriginalName() }}"
                            class="h-[75vh] w-full rounded-lg border border-zinc-200 dark:border-zinc-700"
                        ></iframe>
                    @elseif ($this->previewText !== null)
                        <flux:text size="sm">{{ __('This is the text the AI will read from the file.') }}</flux:text>
                        <pre class="max-h-[70vh] overflow-auto whitespace-pre-wrap rounded-lg bg-zinc-50 p-4 font-sans text-sm text-zinc-800 dark:bg-zinc-800 dark:text-zinc-200">{{ $this->previewText }}</pre>
                    @else
                        <x-notice tone="warning" icon="document-magnifying-glass" :title="__('No text found')">
                            {{ __('We could not read any text from this file. It may be empty or damaged.') }}
                        </x-notice>
                    @endif
                </div>
            @endif
        </flux:modal>

        {{-- Step 1: upload --}}
        <form wire:submit="generate" class="relative space-y-6 rounded-xl border border-zinc-200 p-4 sm:p-6 dark:border-zinc-700">
            <flux:field>
                <flux:label>{{ __('Files') }}</flux:label>
                <flux:description>
                    {{ __('PDF, JPG, PNG, WEBP, TXT or DOCX. Up to :max files, :size MB each. All files are turned into one set of cards.', ['max' => SourceDocument::MAX_FILES, 'size' => $this->maxFileMegabytes]) }}
                </flux:description>

                {{-- Drop zone: the invisible file input covers the whole box, so clicking or dropping files both work. --}}
                @if (count($uploads) < SourceDocument::MAX_FILES)
                    <label class="relative flex cursor-pointer flex-col items-center justify-center gap-1 rounded-xl border-2 border-dashed border-zinc-300 px-4 py-8 text-center transition hover:border-zinc-400 hover:bg-zinc-50 focus-within:border-zinc-500 dark:border-zinc-600 dark:hover:border-zinc-500 dark:hover:bg-white/5">
                        <flux:icon.arrow-up-tray class="mb-1 size-6 text-zinc-400" />
                        <span class="text-sm font-medium text-zinc-800 dark:text-white">
                            {{ $uploads === [] ? __('Choose files or drag them here') : __('Add more files') }}
                        </span>
                        <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('You can select several files at once.') }}</span>
                        <input
                            type="file"
                            multiple
                            wire:model="newUploads"
                            accept=".pdf,.jpg,.jpeg,.png,.webp,.txt,.docx,application/pdf,image/jpeg,image/png,image/webp,text/plain,application/vnd.openxmlformats-officedocument.wordprocessingml.document"
                            class="absolute inset-0 size-full cursor-pointer opacity-0"
                            data-test="upload-input"
                        />
                    </label>
                @endif

                <div wire:loading.flex wire:target="newUploads" class="items-center gap-2 text-sm text-zinc-500">
                    <flux:icon.loading class="size-4" /> {{ __('Uploading…') }}
                </div>

                @if ($uploads !== [])
                    <ul class="mt-3 divide-y divide-zinc-200 rounded-xl border border-zinc-200 dark:divide-zinc-700 dark:border-zinc-700" data-test="upload-list">
                        @foreach ($uploads as $index => $file)
                            @php
                                $kind = UploadPreviews::kind($file);
                            @endphp
                            <li wire:key="upload-{{ $file->getFilename() }}" class="flex items-center gap-1 p-2 ps-2">
                                {{-- Clicking the thumbnail or the name opens the preview. --}}
                                <button
                                    type="button"
                                    wire:click="openPreview({{ $index }})"
                                    class="flex min-w-0 flex-1 items-center gap-3 rounded-lg p-1 text-start hover:bg-zinc-50 dark:hover:bg-white/5"
                                    data-test="preview-upload-{{ $index }}"
                                >
                                    @if ($kind === 'image')
                                        <img src="{{ route('ai-uploads.preview', $file->getFilename()) }}" alt="" class="size-10 shrink-0 rounded-md object-cover" />
                                    @else
                                        <div class="flex size-10 shrink-0 items-center justify-center rounded-md bg-zinc-100 dark:bg-zinc-700">
                                            <flux:icon.document-text class="size-5 text-zinc-500 dark:text-zinc-300" />
                                        </div>
                                    @endif
                                    <div class="min-w-0 flex-1">
                                        <div class="truncate text-sm font-medium text-zinc-800 dark:text-white">{{ $file->getClientOriginalName() }}</div>
                                        <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $this->humanSize((int) $file->getSize()) }}</div>
                                    </div>
                                </button>
                                <flux:button size="sm" variant="ghost" icon="eye" wire:click="openPreview({{ $index }})" :tooltip="__('View')" :aria-label="__('View :name', ['name' => $file->getClientOriginalName()])" />
                                <flux:button size="sm" variant="ghost" icon="x-mark" wire:click="removeFile({{ $index }})" :tooltip="__('Remove')" :aria-label="__('Remove :name', ['name' => $file->getClientOriginalName()])" />
                            </li>
                        @endforeach
                    </ul>
                    <flux:text size="sm" class="mt-2">
                        {{ trans_choice(':count file selected.|:count files selected.', count($uploads)) }}
                    </flux:text>
                @endif

                {{-- Livewire's own upload step failed (file over the server's limit, too many at once, network). --}}
                @if ($errors->has('newUploads') || $errors->has('newUploads.*'))
                    <flux:text size="sm" class="mt-2 font-medium text-red-500! dark:text-red-400!" data-test="upload-failed">
                        {{ __('Some files could not be uploaded. Each file must be :size MB or smaller. If you picked several large files at once, try adding them a few at a time.', ['size' => $this->maxFileMegabytes]) }}
                    </flux:text>
                @endif

                @foreach ($errors->get('uploads') as $message)
                    <flux:text size="sm" class="mt-2 font-medium text-red-500! dark:text-red-400!">{{ $message }}</flux:text>
                @endforeach
                @foreach ($errors->get('uploads.*') as $messages)
                    @foreach ($messages as $message)
                        <flux:text size="sm" class="mt-2 font-medium text-red-500! dark:text-red-400!">{{ $message }}</flux:text>
                    @endforeach
                @endforeach
            </flux:field>

            <div class="grid gap-6 sm:grid-cols-2">
                <flux:select wire:model="style" :label="__('Question style')">
                    @foreach (QuestionStyle::cases() as $option)
                        <flux:select.option :value="$option->value">{{ $option->label() }}</flux:select.option>
                    @endforeach
                </flux:select>

                <flux:input
                    wire:model="count"
                    type="number"
                    :min="GenerationOptions::MIN_CARDS"
                    :placeholder="__('No limit')"
                    :label="__('Number of cards')"
                    :description="__('Leave empty to get as many cards as the files support.')"
                />
            </div>

            <flux:radio.group wire:model.live="target" :label="__('Add the cards to')">
                <flux:radio value="existing" :label="__('An existing reviewer')" />
                <flux:radio value="new" :label="__('A new reviewer')" />
            </flux:radio.group>

            @if ($target === 'existing')
                <flux:select wire:model="targetDeckId" :label="__('Reviewer')">
                    @foreach ($this->decks as $option)
                        <flux:select.option :value="$option->id">{{ $option->title }}</flux:select.option>
                    @endforeach
                </flux:select>
            @else
                <flux:input wire:model="newDeckTitle" :label="__('New reviewer title')" maxlength="100" :placeholder="__('e.g. Biology chapter 3')" />
            @endif

            <flux:text size="sm">
                {{ __('Cards are written in the same language as your files, using only what is in them. Large photos are shrunk before sending.') }}
            </flux:text>

            <x-notice tone="neutral" icon="shield-check" :title="__('Before you upload')">
                {{ __("Only upload files you have the right to use, and don't upload private or sensitive documents. Files are sent to Google's Gemini AI to create the cards and are deleted from our server right after. AI can make mistakes, so check the cards before saving.") }}
                <flux:link :href="route('privacy')" target="_blank">{{ __('Privacy Policy') }}</flux:link>
            </x-notice>

            <div class="flex flex-wrap items-center justify-between gap-3">
                @if ($this->remaining !== null)
                    <flux:text size="sm" data-test="remaining">
                        {{ trans_choice(':count AI generation left today.|:count AI generations left today.', $this->remaining) }}
                    </flux:text>
                @else
                    <span></span>
                @endif

                <flux:button type="submit" variant="primary" icon="sparkles" wire:loading.attr="disabled" wire:target="generate,newUploads" data-test="generate-button">
                    <span wire:loading.remove wire:target="generate">{{ __('Generate cards') }}</span>
                    <span wire:loading wire:target="generate">{{ __('Generating…') }}</span>
                </flux:button>
            </div>

            {{-- Loading overlay while the AI works (can take minutes for many cards). --}}
            <div wire:loading.flex wire:target="generate" class="absolute inset-0 flex-col items-center justify-center gap-3 rounded-xl bg-white/85 text-center dark:bg-zinc-900/85">
                <flux:icon.loading class="size-8" />
                <flux:heading>{{ __('Generating…') }}</flux:heading>
                <flux:text size="sm">{{ __('Reading your files and writing cards. This usually takes under a minute; 150 cards or more can take a few minutes. Keep this page open.') }}</flux:text>
            </div>
        </form>
    @else
        {{-- Step 2: review --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <flux:heading size="lg">{{ __('Review your cards') }}</flux:heading>
                <flux:text>{{ __('Edit, untick or remove cards. Nothing is saved until you add them.') }}</flux:text>
            </div>
            <flux:button variant="ghost" icon="arrow-uturn-left" x-on:click="$dispatch('confirm-action', {
                title: @js(__('Discard these cards?')),
                message: @js(__('The cards below have not been saved. Starting over throws them away.')),
                confirm: @js(__('Discard and start over')),
                icon: 'undo',
                run: () => $wire.startOver(),
            })">
                {{ __('Start over') }}
            </flux:button>
        </div>

        <ul class="space-y-3">
            @foreach ($cards as $index => $card)
                <li wire:key="generated-{{ $index }}" @class([
                    'rounded-xl border p-4 transition-opacity',
                    'border-zinc-200 dark:border-zinc-700' => $card['selected'],
                    'border-dashed border-zinc-300 opacity-60 dark:border-zinc-600' => ! $card['selected'],
                ])>
                    <div class="mb-3 flex items-center justify-between gap-2">
                        <flux:checkbox wire:model.live="cards.{{ $index }}.selected" :label="__('Card :n', ['n' => $index + 1])" />
                        <flux:button size="sm" variant="ghost" icon="trash" wire:click="removeCard({{ $index }})" :aria-label="__('Remove card')" />
                    </div>
                    <div class="grid gap-3 md:grid-cols-2">
                        <flux:textarea wire:model="cards.{{ $index }}.front" :label="__('Question')" rows="3" />
                        <flux:textarea wire:model="cards.{{ $index }}.back" :label="__('Answer')" rows="3" />
                    </div>
                </li>
            @endforeach
        </ul>

        <div class="space-y-4 rounded-xl border border-zinc-200 p-4 sm:p-6 dark:border-zinc-700">
            <flux:radio.group wire:model.live="target" :label="__('Add the cards to')">
                <flux:radio value="existing" :label="__('An existing reviewer')" />
                <flux:radio value="new" :label="__('A new reviewer')" />
            </flux:radio.group>

            @if ($target === 'existing')
                <flux:select wire:model="targetDeckId" :label="__('Reviewer')">
                    @foreach ($this->decks as $option)
                        <flux:select.option :value="$option->id">{{ $option->title }}</flux:select.option>
                    @endforeach
                </flux:select>
            @else
                <flux:input wire:model="newDeckTitle" :label="__('New reviewer title')" maxlength="100" />
            @endif

            <div class="flex justify-end">
                <flux:button variant="primary" icon="plus" wire:click="save" :disabled="$this->selectedCount === 0" data-test="save-generated-button">
                    {{ trans_choice('Add :count card to reviewer|Add :count cards to reviewer', $this->selectedCount) }}
                </flux:button>
            </div>
        </div>
    @endif
</div>
