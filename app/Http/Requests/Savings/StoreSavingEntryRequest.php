<?php

namespace App\Http\Requests\Savings;

use App\Enums\SavingEntryType;
use App\Models\SavingGoal;
use App\Models\Workspace;
use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSavingEntryRequest extends FormRequest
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
        /** @var SavingGoal|null $saving */
        $saving = $this->route('saving');
        $workspaceId = $saving->workspace_id ?? Workspace::current()?->id;

        return [
            'type' => ['required', Rule::enum(SavingEntryType::class)],
            'amount' => ['required', 'integer', 'min:1', 'max:'.Money::MAX_AMOUNT],
            'occurred_on' => ['required', 'date_format:Y-m-d'],
            'account_id' => [
                'nullable',
                'integer',
                Rule::exists('accounts', 'id')->where('workspace_id', $workspaceId),
            ],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
