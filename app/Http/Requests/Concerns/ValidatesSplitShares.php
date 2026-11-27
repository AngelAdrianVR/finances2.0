<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Contracts\Validation\Validator;

/**
 * Validates the per-person amounts of a shared movement.
 *
 * The parts must add up to the declared total and can only be assigned to the
 * creator and the selected participants, so a crafted request cannot send money
 * to an arbitrary user id or change the total amount behind the user's back.
 */
trait ValidatesSplitShares
{
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $this->validateSplit($validator);
            },
        ];
    }

    private function validateSplit(Validator $validator): void
    {
        if (! $this->boolean('split_enabled')) {
            return;
        }

        // A split always needs someone else besides its creator; without it the
        // movement is just a regular income or outcome.
        if (array_filter((array) $this->input('split_with', [])) === []) {
            $validator->errors()->add(
                'split_with',
                'Selecciona al menos una persona para dividir el monto.'
            );

            return;
        }

        $amounts = $this->input('split_amounts');

        if (! is_array($amounts) || $amounts === []) {
            return;
        }

        $allowedIds = array_map('intval', array_merge(
            [(int) $this->user()?->id],
            (array) $this->input('split_with', []),
        ));

        $unknownIds = array_diff(array_map('intval', array_keys($amounts)), $allowedIds);

        if ($unknownIds !== []) {
            $validator->errors()->add(
                'split_amounts',
                'Solo puedes repartir el monto entre las personas seleccionadas.'
            );

            return;
        }

        if ($validator->errors()->has('amount')) {
            return;
        }

        $sum = round(array_sum(array_map('floatval', $amounts)), 2);
        $total = round((float) $this->input('amount'), 2);

        if (abs($sum - $total) > 0.009) {
            $validator->errors()->add(
                'split_amounts',
                'La suma de las partes debe ser igual al monto total.'
            );
        }
    }
}
