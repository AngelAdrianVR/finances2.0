<?php

namespace App\Actions\Incomes;

use App\Models\Income;
use App\Models\RecurringIncome;
use App\Services\CalendarService;
use App\Services\SharedIncomeService;
use App\Services\SplitAllocationService;
use App\Services\TotalMoneyService;

class UpdateIncomeAction
{
    public function __construct(
        private readonly TotalMoneyService $totalMoneyService,
        private readonly CalendarService $calendarService,
        private readonly SharedIncomeService $sharedIncomeService,
        private readonly SplitAllocationService $splitAllocationService,
    ) {}

    public function execute(Income $income, array $data): Income
    {
        $creatorId = auth()->id();
        $oldAmount = $income->amount;
        $wasSplit = (bool) $income->split_enabled;
        $wasRecurring = RecurringIncome::where('concept', $income->concept)
            ->where('user_id', $creatorId)
            ->exists();

        $isRecurring = ! empty($data['is_recurring_income']);
        $splitUserIds = $this->resolveSplitUserIds($data);
        $isSplit = $splitUserIds !== [];
        $linkedAmounts = [];

        // Revierte la parte anterior a cada usuario vinculado y elimina sus registros
        // para que el nuevo reparto no duplique montos ni deje saldos descuadrados.
        if ($wasSplit) {
            $this->sharedIncomeService->refund($income);
        }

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

        // If recurring status changed or concept changed, clean up old recurring records
        if ($wasRecurring && (! $isRecurring || $data['concept'] !== $income->concept)) {
            RecurringIncome::where('concept', $income->concept)
                ->where('user_id', auth()->id())
                ->delete();
            $this->calendarService->removeByTitle($income->concept, 'Ingreso recurrente', auth()->id(), now()->toDateString());
        }

        $income->update($data);

        // Adjust global balance
        $this->totalMoneyService->adjust(auth()->user(), $oldAmount, $income->amount);

        // Cada usuario vinculado registra su nueva parte y se le suma a su saldo disponible.
        if ($isSplit) {
            $this->sharedIncomeService->distribute($income, $linkedAmounts);
        }

        // Re-create recurring if needed
        if ($isRecurring) {
            // Clean old calendar events for this concept
            $this->calendarService->removeByTitle($income->concept, 'Ingreso recurrente', auth()->id(), now()->toDateString());

            RecurringIncome::updateOrCreate(
                [
                    'concept' => $data['concept'],
                    'user_id' => auth()->id(),
                ],
                $data + ['user_id' => auth()->id()]
            );

            $this->calendarService->generateRecurringEvents([
                'type' => 'Ingreso recurrente',
                'title' => $data['concept'],
                'amount' => $data['amount'],
                'category' => $data['category'] ?? null,
                'description' => $data['description'] ?? null,
                'periodicity' => $data['periodicity'],
                'payment_method' => $data['payment_method'] ?? null,
                'user_id' => auth()->id(),
                'created_at' => $data['created_at'] ?? $income->created_at,
            ], true);
        }

        return $income->fresh();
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
