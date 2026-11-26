<?php

namespace App\Http\Requests\Accounts;

use App\Enums\AccountType;
use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAccountRequest extends FormRequest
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
            'name' => ['sometimes', 'required', 'string', 'max:80'],
            'type' => ['sometimes', 'required', Rule::enum(AccountType::class)],
            'icon' => ['sometimes', 'string', 'max:40'],
            'color' => ['sometimes', 'string', 'max:20'],
            'initial_balance' => ['sometimes', 'integer', 'min:-'.Money::MAX_AMOUNT, 'max:'.Money::MAX_AMOUNT],
            'include_in_total' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:32767'],
        ];
    }
}
