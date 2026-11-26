<?php

namespace App\Http\Requests\Savings;

use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;

class StoreSavingGoalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'target_amount' => ['required', 'integer', 'min:1', 'max:'.Money::MAX_AMOUNT],
            'target_date' => ['nullable', 'date_format:Y-m-d'],
            'icon' => ['sometimes', 'string', 'max:40'],
            'color' => ['sometimes', 'string', 'max:20'],
        ];
    }
}
