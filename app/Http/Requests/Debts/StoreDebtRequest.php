<?php

namespace App\Http\Requests\Debts;

use App\Enums\DebtDirection;
use App\Enums\DebtKind;
use App\Models\Workspace;
use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDebtRequest extends FormRequest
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
        $workspaceId = Workspace::current()?->id;

        return [
            'direction' => ['required', Rule::enum(DebtDirection::class)],
            'kind' => ['nullable', Rule::enum(DebtKind::class)],
            'counterparty' => ['required', 'string', 'max:100'],
            'principal' => ['required', 'integer', 'min:1', 'max:'.Money::MAX_AMOUNT],
            'interest_amount' => ['nullable', 'integer', 'min:0', 'max:'.Money::MAX_AMOUNT],
            'started_on' => ['required', 'date_format:Y-m-d'],
            'due_on' => ['nullable', 'date_format:Y-m-d'],
            'installment_count' => ['nullable', 'integer', 'min:1', 'max:600'],
            'installment_amount' => ['nullable', 'integer', 'min:1', 'max:'.Money::MAX_AMOUNT],
            'installment_day' => ['nullable', 'integer', 'min:1', 'max:31'],
            'note' => ['nullable', 'string', 'max:255'],
            'account_id' => [
                'nullable',
                'integer',
                Rule::exists('accounts', 'id')->where('workspace_id', $workspaceId),
            ],
        ];
    }
}
