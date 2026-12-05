<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\CardFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $deck_id
 * @property string $front
 * @property string $back
 * @property float $ease_factor
 * @property int $interval
 * @property int $repetitions
 * @property CarbonImmutable|null $due_at null means the card is new (never reviewed)
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at set while the card is in the Trash
 * @property-read Deck $deck
 */
#[Fillable(['front', 'back'])]
class Card extends Model
{
    /** @use HasFactory<CardFactory> */
    use HasFactory;

    // Deleting moves the card to the Trash (deleted_at); see App\Services\Trash.
    use SoftDeletes;

    /**
     * Default values for a brand-new card (mirrors the column defaults).
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'ease_factor' => 2.50,
        'interval' => 0,
        'repetitions' => 0,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'deck_id' => 'integer',
            'ease_factor' => 'float',
            'interval' => 'integer',
            'repetitions' => 'integer',
            'due_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Deck, $this>
     */
    public function deck(): BelongsTo
    {
        return $this->belongsTo(Deck::class);
    }

    /**
     * @return HasMany<Review, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /**
     * Cards that have been reviewed before and are due again.
     *
     * @param  Builder<Card>  $query
     */
    #[Scope]
    protected function due(Builder $query, ?CarbonInterface $now = null): void
    {
        self::constrainToDue($query, $now);
    }

    /**
     * Cards that have never been reviewed.
     *
     * @param  Builder<Card>  $query
     */
    #[Scope]
    protected function new(Builder $query): void
    {
        self::constrainToNew($query);
    }

    /**
     * The single definition of a "due" card, shared by the due() scope and Deck's counts.
     *
     * @param  Builder<Card>  $query
     */
    public static function constrainToDue(Builder $query, ?CarbonInterface $now = null): void
    {
        $query->whereNotNull('due_at')->where('due_at', '<=', $now ?? now());
    }

    /**
     * The single definition of a "new" card, shared by the new() scope and Deck's counts.
     *
     * @param  Builder<Card>  $query
     */
    public static function constrainToNew(Builder $query): void
    {
        $query->whereNull('due_at');
    }

    public function isNew(): bool
    {
        return $this->due_at === null;
    }
}
