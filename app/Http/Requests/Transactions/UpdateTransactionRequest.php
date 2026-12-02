<?php

namespace App\Http\Requests\Transactions;

use App\Enums\TransactionType;
use App\Models\Transaction;
use App\Models\Workspace;
use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTransactionRequest extends FormRequest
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
        /** @var Transaction|null $transaction */
        $transaction = $this->route('transaction');
        $workspaceId = $transaction->workspace_id ?? Workspace::current()?->id;

        return [
            'type' => ['sometimes', 'required', Rule::enum(TransactionType::class)],
            'account_id' => [
                'sometimes',
                'required',
                'integer',
                Rule::exists('accounts', 'id')->where('workspace_id', $workspaceId),
            ],
            'to_account_id' => [
                'nullable',
                'integer',
                Rule::exists('accounts', 'id')->where('workspace_id', $workspaceId),
            ],
            'category_id' => [
                'nullable',
                'integer',
                Rule::exists('categories', 'id')->where('workspace_id', $workspaceId),
            ],
            'amount' => ['sometimes', 'required', 'integer', 'min:1', 'max:'.Money::MAX_AMOUNT],
            'occurred_on' => ['sometimes', 'required', 'date_format:Y-m-d'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
