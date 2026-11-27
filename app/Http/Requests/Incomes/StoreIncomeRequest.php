<?php

namespace App\Http\Requests\Incomes;

use App\Http\Requests\Concerns\ValidatesSplitShares;
use Illuminate\Foundation\Http\FormRequest;

class StoreIncomeRequest extends FormRequest
{
    use ValidatesSplitShares;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'amount'              => ['required', 'numeric', 'min:0', 'max:999999'],
            'concept'             => ['required', 'string', 'max:50'],
            'category'            => ['nullable', 'string'],
            'payment_method'      => ['nullable', 'string'],
            'created_at'          => ['required', 'date'],
            'description'         => ['nullable', 'string', 'max:255'],
            'is_recurring_income' => ['nullable', 'boolean'],
            'periodicity'         => ['required_if:is_recurring_income,true', 'nullable', 'string'],
            'split_enabled'       => ['nullable', 'boolean'],
            'split_with'          => ['nullable', 'array'],
            'split_with.*'        => ['integer', 'exists:users,id'],
            'split_amounts'       => ['nullable', 'array'],
            'split_amounts.*'     => ['numeric', 'min:0', 'max:999999'],
        ];
    }

    public function messages(): array
    {
        return [
            'amount.required'              => 'El monto es obligatorio.',
            'amount.numeric'               => 'El monto debe ser un número.',
            'amount.min'                   => 'El monto no puede ser negativo.',
            'amount.max'                   => 'El monto no puede exceder 999,999.',
            'concept.required'             => 'El concepto es obligatorio.',
            'concept.max'                  => 'El concepto no debe exceder 50 caracteres.',
            'created_at.required'          => 'La fecha es obligatoria.',
            'periodicity.required_if'      => 'La periodicidad es obligatoria para ingresos recurrentes.',
        ];
    }
}
