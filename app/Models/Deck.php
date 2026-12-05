<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\DeckFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

/**
 * @property int $id
 * @property int $user_id
 * @property string $title
 * @property string|null $description
 * @property bool $is_public
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at set while the deck is in the Trash
 * @property-read User $user
 * @property-read int|null $cards_count
 * @property-read int|null $due_cards_count
 * @property-read int|null $new_cards_count
 *
 * @method static Builder<static> withStudyCounts(?CarbonInterface $now = null) the #[Scope] below, for editors that cannot see scopes
 */
#[Fillable(['title', 'description', 'is_public'])]
class Deck extends Model
{
    /** @use HasFactory<DeckFactory> */
    use HasFactory;

    // Deleting moves the deck to the Trash (deleted_at); see App\Services\Trash.
    use SoftDeletes;

    /**
     * Most new (never-reviewed) cards introduced in one study session.
     */
    public const NEW_CARDS_PER_SESSION = 20;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'is_public' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<Card, $this>
     */
    public function cards(): HasMany
    {
        return $this->hasMany(Card::class);
    }

    /**
     * Adds cards_count, due_cards_count and new_cards_count to a deck query in one SQL statement.
     *
     * @param  Builder<Deck>  $query
     */
    #[Scope]
    protected function withStudyCounts(Builder $query, ?CarbonInterface $now = null): void
    {
        $now ??= now();

        $query->withCount([
            'cards',
            'cards as due_cards_count' => fn (Builder $cards) => Card::constrainToDue($cards, $now),
            'cards as new_cards_count' => fn (Builder $cards) => Card::constrainToNew($cards),
        ]);
    }

    /**
     * Number of cards a study session would show right now:
     * every due card plus up to NEW_CARDS_PER_SESSION new ones.
     * Requires the counts from withStudyCounts().
     */
    public function studyableCount(): int
    {
        return (int) $this->due_cards_count + min((int) $this->new_cards_count, self::NEW_CARDS_PER_SESSION);
    }

    /**
     * The ids of the cards for a study session, in the order they should be shown:
     * due cards first (most overdue first), then up to NEW_CARDS_PER_SESSION new cards (oldest first).
     *
     * @return list<int>
     */
    public function studyQueue(?CarbonInterface $now = null): array
    {
        $due = $this->cards()->due($now)->orderBy('due_at')->orderBy('id')->pluck('id');

        $new = $this->cards()->new()->orderBy('id')->limit(self::NEW_CARDS_PER_SESSION)->pluck('id');

        return array_values($due->concat($new)->map(fn (mixed $id): int => (int) $id)->all());
    }

    /**
     * Add several new cards at once (all or nothing). Returns how many were added.
     *
     * @param  list<array{front: string, back: string}>  $cards
     */
    public function addCards(array $cards): int
    {
        DB::transaction(fn () => $this->cards()->createMany($cards));

        return count($cards);
    }

    /**
     * When the next card in this deck becomes due after $now, or null if nothing is scheduled.
     */
    public function nextDueAt(?CarbonInterface $now = null): ?CarbonImmutable
    {
        $next = $this->cards()->where('due_at', '>', $now ?? now())->min('due_at');

        return $next === null ? null : CarbonImmutable::parse($next);
    }
}
