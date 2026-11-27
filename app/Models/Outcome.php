<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Outcome extends Model
{
    protected $fillable = [
        'amount',
        'concept',
        'category',
        'payment_method',
        'description',
        'created_at',
        'automatically_created',
        'split_enabled',
        'split_with',
        'split_amounts',
        'is_credit',
        'payment_due_date',
        'reminder_last_sent_date',
        'user_id',
        'parent_outcome_id',
    ];

    protected $casts = [
        'amount' => 'float',
        'automatically_created' => 'boolean',
        'split_enabled' => 'boolean',
        'split_with' => 'array',
        'split_amounts' => 'array',
        'is_credit' => 'boolean',
        'payment_due_date' => 'date',
        'reminder_last_sent_date' => 'date',
        'created_at' => 'datetime',
    ];

    // ========================
    // Relationships
    // ========================

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Shared expense that generated this outcome (only for linked users).
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Outcome::class, 'parent_outcome_id');
    }

    /**
     * Auto-generated outcomes for the linked users of a shared expense.
     */
    public function linkedOutcomes(): HasMany
    {
        return $this->hasMany(Outcome::class, 'parent_outcome_id');
    }

    // ========================
    // Accessors
    // ========================

    /**
     * Total amount of a shared expense (every participant's share combined).
     * For regular outcomes it is just the stored amount.
     */
    public function getSplitTotalAmountAttribute(): float
    {
        if (! $this->split_enabled) {
            return round((float) $this->amount, 2);
        }

        $amounts = $this->split_amounts;

        if (is_array($amounts) && $amounts !== []) {
            return round(array_sum(array_map('floatval', $amounts)), 2);
        }

        $totalPeople = count($this->split_with ?? []) + 1;

        return round((float) $this->amount * $totalPeople, 2);
    }

    // ========================
    // Scopes
    // ========================

    public function scopeForUser(Builder $query, ?int $userId = null): Builder
    {
        return $query->where('user_id', $userId ?? auth()->id());
    }

    public function scopeByCategory(Builder $query, string $category): Builder
    {
        return $query->where('category', $category);
    }

    public function scopeBetweenDates(Builder $query, string $start, string $end): Builder
    {
        return $query->whereBetween('created_at', [$start, $end]);
    }

    public function scopeSplit(Builder $query): Builder
    {
        return $query->where('split_enabled', true);
    }
}
