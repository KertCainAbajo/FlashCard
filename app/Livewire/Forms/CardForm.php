<?php

namespace App\Livewire\Forms;

use App\Models\Card;
use App\Models\Deck;
use Livewire\Form;

/**
 * Add / edit form for one card. pages::decks.show uses two instances:
 * one for the "Add a card" form and one for the inline editor.
 * Authorization is done by the component before calling these methods.
 */
class CardForm extends Form
{
    /**
     * Longest text allowed on one side of a card.
     */
    public const SIDE_MAX_LENGTH = 2000;

    public string $front = '';

    public string $back = '';

    /**
     * @return array<string, array<int, string>>
     */
    protected function rules(): array
    {
        $side = ['required', 'string', 'max:'.self::SIDE_MAX_LENGTH];

        return [
            'front' => $side,
            'back' => $side,
        ];
    }

    /**
     * Names used in error messages: users see "Question" and "Answer", not front and back.
     *
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'front' => __('question'),
            'back' => __('answer'),
        ];
    }

    public function fillFrom(Card $card): void
    {
        $this->front = $card->front;
        $this->back = $card->back;
    }

    public function createIn(Deck $deck): Card
    {
        return $deck->cards()->create($this->validatedAttributes());
    }

    /**
     * Only the text changes; the card keeps its review schedule.
     */
    public function update(Card $card): void
    {
        $card->update($this->validatedAttributes());
    }

    /**
     * @return array{front: string, back: string}
     */
    private function validatedAttributes(): array
    {
        $this->validate();

        return [
            'front' => trim($this->front),
            'back' => trim($this->back),
        ];
    }
}
