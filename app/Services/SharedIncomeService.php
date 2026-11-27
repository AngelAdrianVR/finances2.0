<?php

namespace App\Services;

use App\Models\Income;
use App\Models\User;

/**
 * Handles shared (split) incomes.
 *
 * A shared income is registered by its creator, and every linked user gets an
 * auto-generated income with their proportional share. Because those records
 * count as real income, each linked user's available balance (users.total_money)
 * must be incremented by that share, and subtracted again when the income is
 * updated or removed. Otherwise the theoretical income totals diverge from the
 * real balance.
 */
class SharedIncomeService
{
    public function __construct(
        private readonly TotalMoneyService $totalMoneyService,
    ) {}

    /**
     * Create the auto-generated income for every linked user and add their
     * share to their available balance.
     *
     * @param  array<int, float>  $amounts  Share per linked user, keyed by user id.
     */
    public function distribute(Income $income, array $amounts): void
    {
        foreach ($amounts as $userId => $amount) {
            $amount = round((float) $amount, 2);

            if ($amount <= 0) {
                continue;
            }

            $linkedIncome = Income::create([
                'amount' => $amount,
                'concept' => $income->concept,
                'category' => $income->category,
                'payment_method' => $income->payment_method,
                'description' => $income->description,
                'created_at' => $income->created_at,
                'automatically_created' => true,
                'split_enabled' => false,
                'split_with' => null,
                'split_amounts' => null,
                'parent_income_id' => $income->id,
                'user_id' => $userId,
            ]);

            $linkedUser = User::find($userId);

            if ($linkedUser) {
                $this->totalMoneyService->increment($linkedUser, $linkedIncome->amount);
            }
        }
    }

    /**
     * Subtract the proportional share from every linked user and delete their
     * auto-generated incomes. Runs before updating or deleting the creator's
     * income so no balance is lost or counted twice.
     */
    public function refund(Income $income): void
    {
        $linkedIncomes = Income::where('parent_income_id', $income->id)->get();

        foreach ($linkedIncomes as $linkedIncome) {
            $linkedUser = User::find($linkedIncome->user_id);

            if ($linkedUser) {
                $this->totalMoneyService->decrement($linkedUser, $linkedIncome->amount);
            }

            $linkedIncome->delete();
        }
    }
}
