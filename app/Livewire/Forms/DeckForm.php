<?php

namespace App\Livewire\Forms;

use App\Models\Deck;
use App\Models\User;
use Livewire\Form;

/**
 * Create / edit form for a deck. Used by pages::decks.create and pages::decks.edit.
 * Authorization is done by the components before calling these methods.
 */
class DeckForm extends Form
{
    public string $title = '';

    public string $description = '';

    /**
     * @return array<string, array<int, string>>
     */
    protected function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function fillFrom(Deck $deck): void
    {
        $this->title = $deck->title;
        $this->description = $deck->description ?? '';
    }

    public function createFor(User $user): Deck
    {
        return $user->decks()->create($this->validatedAttributes());
    }

    public function update(Deck $deck): void
    {
        $deck->update($this->validatedAttributes());
    }

    /**
     * @return array{title: string, description: string|null}
     */
    private function validatedAttributes(): array
    {
        $this->validate();

        return [
            'title' => trim($this->title),
            'description' => filled($this->description) ? trim($this->description) : null,
        ];
    }
}
