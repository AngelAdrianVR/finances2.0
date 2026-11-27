<?php

namespace App\Services;

/**
 * Allocates the total of a shared movement among its participants.
 *
 * Amounts are handled in cents so the shares always add up to the total:
 * the leftover cents of an uneven division are assigned to the first participants
 * instead of being lost or duplicated.
 */
class SplitAllocationService
{
    /**
     * Equal shares for every participant, keyed by user id.
     *
     * @param  array<int, int>  $participantIds
     * @return array<int, float>
     */
    public function evenSplit(float $total, array $participantIds): array
    {
        return $this->allocate($this->toCents($total), $this->normalizeIds($participantIds));
    }

    /**
     * Keeps only the given participants from a [user_id => amount] map, so an
     * unexpected id can never receive money that belongs to someone else.
     *
     * @param  array<int|string, mixed>  $rawAmounts
     * @param  array<int, int>  $participantIds
     * @return array<int, float>
     */
    public function normalize(array $rawAmounts, array $participantIds): array
    {
        $normalized = [];

        foreach ($this->normalizeIds($participantIds) as $participantId) {
            $normalized[$participantId] = round((float) ($rawAmounts[$participantId] ?? 0), 2);
        }

        return $normalized;
    }

    /**
     * Amounts to persist for a shared movement. Uses the requested per-person
     * amounts when they add up to something, otherwise splits the total evenly.
     *
     * @param  array<int|string, mixed>|null  $rawAmounts
     * @param  array<int, int>  $participantIds
     * @return array<int, float>
     */
    public function resolve(float $total, ?array $rawAmounts, array $participantIds): array
    {
        $amounts = is_array($rawAmounts) && $rawAmounts !== []
            ? $this->normalize($rawAmounts, $participantIds)
            : [];

        if ($this->total($amounts) <= 0) {
            return $this->evenSplit($total, $participantIds);
        }

        return $amounts;
    }

    /**
     * @param  array<int, float>  $amounts
     */
    public function total(array $amounts): float
    {
        return round(array_sum(array_map('floatval', $amounts)), 2);
    }

    /**
     * @param  array<int, int>  $participantIds
     * @return array<int, int>
     */
    private function normalizeIds(array $participantIds): array
    {
        return array_values(array_unique(array_map('intval', $participantIds)));
    }

    /**
     * @param  array<int, int>  $participantIds
     * @return array<int, float>
     */
    private function allocate(int $cents, array $participantIds): array
    {
        if ($participantIds === []) {
            return [];
        }

        $cents = max(0, $cents);
        $count = count($participantIds);
        $base = intdiv($cents, $count);
        $leftover = $cents - ($base * $count);

        $amounts = [];

        foreach ($participantIds as $participantId) {
            $extra = $leftover > 0 ? 1 : 0;
            $leftover -= $extra;
            $amounts[$participantId] = ($base + $extra) / 100;
        }

        return $amounts;
    }

    private function toCents(float $amount): int
    {
        return (int) round($amount * 100);
    }
}
