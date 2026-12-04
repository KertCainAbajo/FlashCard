<?php

namespace App\Enums;

/**
 * The kind of flashcards the AI generator should write.
 */
enum QuestionStyle: string
{
    case QuestionAnswer = 'qa';
    case MultipleChoice = 'multiple_choice';
    case FillInTheBlank = 'fill_blank';

    public function label(): string
    {
        return match ($this) {
            self::QuestionAnswer => __('Question & Answer'),
            self::MultipleChoice => __('Multiple choice'),
            self::FillInTheBlank => __('Fill in the blank'),
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::QuestionAnswer => __('A question on the front, a short answer on the back.'),
            self::MultipleChoice => __('Choices A–D on the front, the correct letter and a short explanation on the back.'),
            self::FillInTheBlank => __('A sentence with a missing word on the front, the missing word on the back.'),
        };
    }
}
