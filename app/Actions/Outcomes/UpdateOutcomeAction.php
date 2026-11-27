<?php

namespace App\Actions\Outcomes;

use App\Models\Outcome;
use App\Models\RecurringOutcome;
use App\Services\CalendarService;
use App\Services\SharedOutcomeService;
use App\Services\SplitAllocationService;
use App\Services\TotalMoneyService;

class UpdateOutcomeAction
{
    public function __construct(
        private readonly TotalMoneyService $totalMoneyService,
        private readonly CalendarService $calendarService,
        private readonly SharedOutcomeService $sharedOutcomeService,
        private readonly SplitAllocationService $splitAllocationService,
    ) {}

    public function execute(Outcome $outcome, array $data): Outcome
    {
        $creatorId = auth()->id();
        $oldAmount = $outcome->amount;
        $wasSplit = (bool) $outcome->split_enabled;
        $wasRecurring = RecurringOutcome::where('concept', $outcome->concept)
            ->where('user_id', $creatorId)
            ->exists();

        $isRecurring = ! empty($data['is_recurring_outcome']);
        $splitUserIds = $this->resolveSplitUserIds($data);
        $isSplit = $splitUserIds !== [];
        $linkedAmounts = [];

        // Crédito: si no es a crédito, nunca debe guardarse una fecha de pago.
        $isCredit = ! empty($data['is_credit']);
        $data['is_credit'] = $isCredit;
        if (! $isCredit) {
            $data['payment_due_date'] = null;
        }

        // Reembolsa la parte anterior a cada usuario vinculado y elimina sus registros
        // para que el nuevo reparto no duplique montos ni deje saldos descuadrados.
        if ($wasSplit) {
            $this->sharedOutcomeService->refund($outcome);
        }

        if ($isSplit) {
            // El creador solo guarda su parte del gasto compartido.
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

        if ($wasRecurring && (! $isRecurring || $data['concept'] !== $outcome->concept)) {
            RecurringOutcome::where('concept', $outcome->concept)
                ->where('user_id', auth()->id())
                ->delete();
            $this->calendarService->removeByTitle($outcome->concept, 'Gasto fijo', auth()->id(), now()->toDateString());
        }

        $outcome->update($data);

        // Los gastos restan saldo, por eso se usa adjustOutcome (signo invertido respecto a los ingresos).
        $this->totalMoneyService->adjustOutcome(auth()->user(), $oldAmount, $outcome->amount);

        // Cada usuario vinculado registra su nueva parte y se le descuenta de su saldo disponible.
        if ($isSplit) {
            $this->sharedOutcomeService->distribute($outcome, $linkedAmounts);
        }

        if ($isRecurring) {
            $this->calendarService->removeByTitle($outcome->concept, 'Gasto fijo', auth()->id(), now()->toDateString());

            RecurringOutcome::updateOrCreate(
                ['concept' => $data['concept'], 'user_id' => auth()->id()],
                $data + ['user_id' => auth()->id()]
            );

            $this->calendarService->generateRecurringEvents([
                'type' => 'Gasto fijo',
                'title' => $data['concept'],
                'amount' => $data['amount'],
                'category' => $data['category'] ?? null,
                'description' => $data['description'] ?? null,
                'periodicity' => $data['periodicity'],
                'payment_method' => $data['payment_method'] ?? null,
                'user_id' => auth()->id(),
                'created_at' => $data['created_at'] ?? $outcome->created_at,
            ], true);
        }

        return $outcome->fresh();
    }

    /**
     * Linked user ids of a shared expense, normalized and without duplicates.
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
