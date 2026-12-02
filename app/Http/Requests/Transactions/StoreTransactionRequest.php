<?php

namespace App\Http\Requests\Transactions;

use App\Enums\TransactionType;
use App\Models\Workspace;
use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTransactionRequest extends FormRequest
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
            'type' => ['required', Rule::enum(TransactionType::class)],
            'account_id' => [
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
            'amount' => ['required', 'integer', 'min:1', 'max:'.Money::MAX_AMOUNT],
            'occurred_on' => ['required', 'date_format:Y-m-d'],
            'note' => ['nullable', 'string', 'max:255'],
            'idempotency_key' => ['nullable', 'string', 'max:64'],
        ];
    }
}
