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

    /** @var TemporaryUploadedFile|null */
    public $upload = null;

    public int $count = 10;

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

    #[Computed]
    public function remaining(): int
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
            'upload' => ['required', 'file', 'max:'.SourceDocument::MAX_KILOBYTES, 'extensions:'.implode(',', SourceDocument::EXTENSIONS)],
            'count' => ['required', 'integer', 'between:'.GenerationOptions::MIN_CARDS.','.GenerationOptions::MAX_CARDS],
            'style' => ['required', Rule::enum(QuestionStyle::class)],
            ...$this->targetRules(),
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
        return [
            'upload' => __('file'),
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
            'upload.max' => __('The file must be 10 MB or smaller.'),
            'upload.extensions' => __('Please upload a PDF, JPG, PNG, WEBP, TXT or DOCX file.'),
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

        try {
            if (! $generator->isAvailable()) {
                throw CardGenerationException::notConfigured();
            }

            if ($limiter->tooMany($user)) {
                $this->errorMessage = __('You have used all :max AI generations for today. You can generate again in :time.', [
                    'max' => $limiter->maxPerDay(),
                    'time' => now()->addSeconds($limiter->availableIn($user))->diffForHumans(syntax: \Carbon\CarbonInterface::DIFF_ABSOLUTE),
                ]);

                return;
            }

            $limiter->hit($user);
            @set_time_limit(180);

            $cards = $generator->generate($this->upload, new GenerationOptions($this->count, QuestionStyle::from($this->style)));

            $this->cards = array_map(fn (array $card): array => [...$card, 'selected' => true], $cards);
        } catch (CardGenerationException $e) {
            $this->errorMessage = $e->getMessage();

            // Google was overloaded and did no work: don't charge the user's daily limit.
            if ($e->reason === CardGenerationException::PROVIDER_OVERLOADED) {
                $limiter->refund($user);
            }
        } finally {
            // Never keep the user's file: remove the temporary upload straight away.
            $this->discardUpload();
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
            'cards' => ['array', 'max:'.GenerationOptions::MAX_CARDS],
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

    private function discardUpload(): void
    {
        if ($this->upload instanceof TemporaryUploadedFile) {
            $this->upload->delete();
        }

        $this->upload = null;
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
        <flux:subheading>{{ __('Upload notes, a PDF or a photo of a page, and AI will write flashcards from it.') }}</flux:subheading>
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
                <flux:label>{{ __('File') }}</flux:label>
                <flux:description>{{ __('PDF, JPG, PNG, WEBP, TXT or DOCX, up to 10 MB.') }}</flux:description>
                <input
                    type="file"
                    wire:model="upload"
                    accept=".pdf,.jpg,.jpeg,.png,.webp,.txt,.docx,application/pdf,image/jpeg,image/png,image/webp,text/plain,application/vnd.openxmlformats-officedocument.wordprocessingml.document"
                    class="block w-full cursor-pointer rounded-lg border border-zinc-200 text-sm text-zinc-700 file:me-3 file:cursor-pointer file:border-0 file:bg-zinc-100 file:px-4 file:py-2.5 file:text-sm file:font-medium dark:border-zinc-600 dark:text-zinc-300 dark:file:bg-zinc-700 dark:file:text-zinc-100"
                    data-test="upload-input"
                />
                <div wire:loading wire:target="upload" class="text-sm text-zinc-500">{{ __('Uploading…') }}</div>
                <flux:error name="upload" />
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
                    :max="GenerationOptions::MAX_CARDS"
                    :label="__('Number of cards')"
                    :description="__('Between :min and :max.', ['min' => GenerationOptions::MIN_CARDS, 'max' => GenerationOptions::MAX_CARDS])"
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
                {{ __('Cards are written in the same language as your file, using only what is in it.') }}
            </flux:text>

            <flux:callout variant="secondary" icon="shield-exclamation">
                <flux:callout.text>
                    {{ __("Don't upload private or sensitive documents. Files are sent to Google's Gemini AI to create the cards and are deleted from our server right after.") }}
                </flux:callout.text>
            </flux:callout>

            <div class="flex flex-wrap items-center justify-between gap-3">
                <flux:text size="sm" data-test="remaining">
                    {{ trans_choice(':count AI generation left today.|:count AI generations left today.', $this->remaining) }}
                </flux:text>

                <flux:button type="submit" variant="primary" icon="sparkles" wire:loading.attr="disabled" wire:target="generate,upload" data-test="generate-button">
                    <span wire:loading.remove wire:target="generate">{{ __('Generate cards') }}</span>
                    <span wire:loading wire:target="generate">{{ __('Generating…') }}</span>
                </flux:button>
            </div>

            {{-- Loading overlay while the AI works (can take up to a minute for big files). --}}
            <div wire:loading.flex wire:target="generate" class="absolute inset-0 flex-col items-center justify-center gap-3 rounded-xl bg-white/85 text-center dark:bg-zinc-900/85">
                <flux:icon.loading class="size-8" />
                <flux:heading>{{ __('Generating…') }}</flux:heading>
                <flux:text size="sm">{{ __('Reading your file and writing cards. This can take up to a minute.') }}</flux:text>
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
