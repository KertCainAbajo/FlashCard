<?php

use App\Enums\QuestionStyle;
use App\Livewire\Forms\CardForm;
use App\Models\Deck;
use App\Services\Ai\CardGenerationException;
use App\Services\Ai\CardGenerator;
use App\Services\Ai\GenerationLimiter;
use App\Services\Ai\GenerationOptions;
use App\Services\Ai\SourceDocument;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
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
     * How many cards to make. Empty (null) = as many as the file supports.
     */
    public ?int $count = null;

    public string $style = QuestionStyle::QuestionAnswer->value;

    /**
     * Where the cards go: "existing" (pick a deck) or "new" (create one on save).
     */
    public string $target = 'existing';

    public ?int $targetDeckId = null;

    public string $newDeckTitle = '';

    /**
     * Generated cards awaiting review. Nothing is saved until save() is called.
     *
     * @var list<array{front: string, back: string, selected: bool}>
     */
    public array $cards = [];

    public ?string $errorMessage = null;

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
        }

        foreach ($problems as $problem) {
            $this->addError('uploads', $problem);
        }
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

    public function removeUpload(int $index): void
    {
        $file = $this->uploads[$index] ?? null;

        if ($file instanceof TemporaryUploadedFile) {
            $file->delete();
        }

        unset($this->uploads[$index]);
        $this->uploads = array_values($this->uploads);
        $this->resetErrorBag('uploads');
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
            'targetDeckId' => ['exclude_unless:target,existing', 'required', 'integer', Rule::exists('decks', 'id')->where('user_id', Auth::id())],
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
            'targetDeckId' => __('deck'),
            'newDeckTitle' => __('new deck title'),
            'cards.*.front' => __('front'),
            'cards.*.back' => __('back'),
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
            @set_time_limit((int) config('services.gemini.total_timeout', 270) + 60);

            $cards = $generator->generate(array_values($this->uploads), new GenerationOptions($this->count, QuestionStyle::from($this->style)));

            $this->cards = array_map(fn (array $card): array => [...$card, 'selected' => true], $cards);
        } catch (CardGenerationException $e) {
            $this->errorMessage = $e->getMessage();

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
            $this->errorMessage = __('Select at least one card to add.');

            return;
        }

        $user = Auth::user();

        $target = $this->target === 'new'
            ? $user->decks()->create(['title' => trim($this->newDeckTitle)])
            : $user->decks()->findOrFail($this->targetDeckId);

        $this->authorize('update', $target);

        $added = $target->addCards($cards);

        Flux::toast(variant: 'success', text: trans_choice(':count card added to ":deck".|:count cards added to ":deck".', $added, ['deck' => $target->title]));

        $this->redirectRoute('decks.show', $target, navigate: true);
    }

    private function discardUploads(): void
    {
        foreach ($this->uploads as $file) {
            if ($file instanceof TemporaryUploadedFile) {
                $file->delete();
            }
        }

        $this->uploads = [];
        $this->newUploads = [];
    }

    public function render()
    {
        return $this->view()->title(__('Generate cards: :title', ['title' => $this->deck->title]));
    }
}; ?>

<div class="mx-auto flex w-full max-w-3xl flex-col gap-6">
    <div>
        <flux:breadcrumbs class="mb-4">
            <flux:breadcrumbs.item :href="route('dashboard')" wire:navigate>{{ __('My decks') }}</flux:breadcrumbs.item>
            <flux:breadcrumbs.item :href="route('decks.show', $deck)" wire:navigate>{{ $deck->title }}</flux:breadcrumbs.item>
            <flux:breadcrumbs.item>{{ __('Generate with AI') }}</flux:breadcrumbs.item>
        </flux:breadcrumbs>

        <flux:heading size="xl" level="1">{{ __('Generate cards with AI') }}</flux:heading>
        <flux:subheading>{{ __('Upload notes, PDFs or photos of pages, and AI will write flashcards from them.') }}</flux:subheading>
    </div>

    @if ($errorMessage)
        <flux:callout variant="danger" icon="exclamation-triangle" data-test="generate-error">
            <flux:callout.text>{{ $errorMessage }}</flux:callout.text>
        </flux:callout>
    @endif

    @if (! $this->available)
        <flux:callout variant="warning" icon="information-circle">
            <flux:callout.heading>{{ __('AI generation is not set up') }}</flux:callout.heading>
            <flux:callout.text>{{ __('Add a GEMINI_API_KEY to the server environment to enable it.') }}</flux:callout.text>
        </flux:callout>
    @elseif ($cards === [])
        {{-- Step 1: upload --}}
        <form wire:submit="generate" class="relative space-y-6 rounded-xl border border-zinc-200 p-4 sm:p-6 dark:border-zinc-700">
            <flux:field>
                <flux:label>{{ __('Files') }}</flux:label>
                <flux:description>
                    {{ __('PDF, JPG, PNG, WEBP, TXT or DOCX. Up to :max files, 10 MB each. All files are turned into one set of cards.', ['max' => SourceDocument::MAX_FILES]) }}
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
                            <li wire:key="upload-{{ $file->getFilename() }}" class="flex items-center gap-3 p-2 ps-3">
                                @if ($file->isPreviewable())
                                    <img src="{{ $file->temporaryUrl() }}" alt="" class="size-10 shrink-0 rounded-md object-cover" />
                                @else
                                    <div class="flex size-10 shrink-0 items-center justify-center rounded-md bg-zinc-100 dark:bg-zinc-700">
                                        <flux:icon.document-text class="size-5 text-zinc-500 dark:text-zinc-300" />
                                    </div>
                                @endif
                                <div class="min-w-0 flex-1">
                                    <div class="truncate text-sm font-medium text-zinc-800 dark:text-white">{{ $file->getClientOriginalName() }}</div>
                                    <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $this->humanSize((int) $file->getSize()) }}</div>
                                </div>
                                <flux:button size="sm" variant="ghost" icon="x-mark" wire:click="removeUpload({{ $index }})" :aria-label="__('Remove :name', ['name' => $file->getClientOriginalName()])" />
                            </li>
                        @endforeach
                    </ul>
                    <flux:text size="sm" class="mt-2">
                        {{ trans_choice(':count file selected.|:count files selected.', count($uploads)) }}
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
                <flux:radio value="existing" :label="__('An existing deck')" />
                <flux:radio value="new" :label="__('A new deck')" />
            </flux:radio.group>

            @if ($target === 'existing')
                <flux:select wire:model="targetDeckId" :label="__('Deck')">
                    @foreach ($this->decks as $option)
                        <flux:select.option :value="$option->id">{{ $option->title }}</flux:select.option>
                    @endforeach
                </flux:select>
            @else
                <flux:input wire:model="newDeckTitle" :label="__('New deck title')" maxlength="100" :placeholder="__('e.g. Biology chapter 3')" />
            @endif

            <flux:text size="sm">
                {{ __('Cards are written in the same language as your files, using only what is in them. Large photos are shrunk before sending.') }}
            </flux:text>

            <flux:callout variant="secondary" icon="shield-exclamation">
                <flux:callout.text>
                    {{ __("Don't upload private or sensitive documents. Files are sent to Google's Gemini AI to create the cards and are deleted from our server right after.") }}
                </flux:callout.text>
            </flux:callout>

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
                <flux:text size="sm">{{ __('Reading your files and writing cards. This usually takes under a minute, but a large number of cards can take a few minutes.') }}</flux:text>
            </div>
        </form>
    @else
        {{-- Step 2: review --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <flux:heading size="lg">{{ __('Review your cards') }}</flux:heading>
                <flux:text>{{ __('Edit, untick or remove cards. Nothing is saved until you add them.') }}</flux:text>
            </div>
            <flux:button variant="ghost" icon="arrow-uturn-left" wire:click="startOver" wire:confirm="{{ __('Discard these cards and start over?') }}">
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
                        <flux:textarea wire:model="cards.{{ $index }}.front" :label="__('Front')" rows="3" />
                        <flux:textarea wire:model="cards.{{ $index }}.back" :label="__('Back')" rows="3" />
                    </div>
                </li>
            @endforeach
        </ul>

        <div class="space-y-4 rounded-xl border border-zinc-200 p-4 sm:p-6 dark:border-zinc-700">
            <flux:radio.group wire:model.live="target" :label="__('Add the cards to')">
                <flux:radio value="existing" :label="__('An existing deck')" />
                <flux:radio value="new" :label="__('A new deck')" />
            </flux:radio.group>

            @if ($target === 'existing')
                <flux:select wire:model="targetDeckId" :label="__('Deck')">
                    @foreach ($this->decks as $option)
                        <flux:select.option :value="$option->id">{{ $option->title }}</flux:select.option>
                    @endforeach
                </flux:select>
            @else
                <flux:input wire:model="newDeckTitle" :label="__('New deck title')" maxlength="100" />
            @endif

            <div class="flex justify-end">
                <flux:button variant="primary" icon="plus" wire:click="save" :disabled="$this->selectedCount === 0" data-test="save-generated-button">
                    {{ trans_choice('Add :count card to deck|Add :count cards to deck', $this->selectedCount) }}
                </flux:button>
            </div>
        </div>
    @endif
</div>
