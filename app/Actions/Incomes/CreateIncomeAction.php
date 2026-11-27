<?php

namespace App\Actions\Incomes;

use App\Models\Income;
use App\Models\RecurringIncome;
use App\Services\CalendarService;
use App\Services\SharedIncomeService;
use App\Services\SplitAllocationService;
use App\Services\TotalMoneyService;

class CreateIncomeAction
{
    public function __construct(
        private readonly TotalMoneyService $totalMoneyService,
        private readonly CalendarService $calendarService,
        private readonly SharedIncomeService $sharedIncomeService,
        private readonly SplitAllocationService $splitAllocationService,
    ) {}

    public function execute(array $data): Income
    {
        $creatorId = auth()->id();
        $data['user_id'] = $creatorId;
        $isRecurring = ! empty($data['is_recurring_income']);
        $splitUserIds = $this->resolveSplitUserIds($data);
        $isSplit = $splitUserIds !== [];
        $linkedAmounts = [];

        if ($isSplit) {
            // El creador solo guarda su parte del ingreso compartido.
            $amounts = $this->splitAllocationService->resolve(
                (float) $data['amount'],
                $data['split_amounts'] ?? null,
                array_merge([$creatorId], $splitUserIds),
            );

            $data['split_with'] = $splitUserIds;
            $data['split_amounts'] = $amounts;
            $data['amount'] = $amounts[$creatorId];

            $linkedAmounts = $amounts;
            unset($linkedAmounts[$creatorId]);
        } else {
            $data['split_enabled'] = false;
            $data['split_with'] = null;
            $data['split_amounts'] = null;
        }

        $income = Income::create($data);

        // Update global balance
        $this->totalMoneyService->increment(auth()->user(), $income->amount);

        // Cada usuario vinculado registra su parte y se le suma a su saldo disponible.
        if ($isSplit) {
            $this->sharedIncomeService->distribute($income, $linkedAmounts);
        }

        // Handle recurring income
        if ($isRecurring) {
            RecurringIncome::create($data);

            $this->calendarService->generateRecurringEvents([
                'type' => 'Ingreso recurrente',
                'title' => $data['concept'],
                'amount' => $data['amount'],
                'category' => $data['category'] ?? null,
                'description' => $data['description'] ?? null,
                'periodicity' => $data['periodicity'],
                'payment_method' => $data['payment_method'] ?? null,
                'user_id' => $data['user_id'],
                'created_at' => $data['created_at'],
            ], true, true); // el primer movimiento ya se registró arriba; solo se agendan las siguientes ocurrencias
        }

        return $income;
    }

    /**
     * Linked user ids of a shared income, normalized and without duplicates.
     *
     * @return array<int, int>
     */
    private function resolveSplitUserIds(array $data): array
    {
        if (empty($data['split_enabled']) || empty($data['split_with'])) {
            return [];
        }

        return array_values(array_unique(array_map('intval', $data['split_with'])));
    }
}
