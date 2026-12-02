<?php

namespace App\Http\Requests\Workspaces;

use App\Enums\WorkspaceType;
use DateTimeZone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWorkspaceRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:80'],
            'type' => ['required', Rule::in([
                WorkspaceType::Family->value,
                WorkspaceType::Group->value,
                WorkspaceType::Event->value,
                WorkspaceType::Other->value,
            ])],
            'icon' => ['sometimes', 'string', 'max:40'],
            'color' => ['sometimes', 'string', 'max:20'],
            'timezone' => ['sometimes', 'string', Rule::in(DateTimeZone::listIdentifiers())],
            'period_start_day' => ['sometimes', 'integer', 'min:1', 'max:28'],
            'starts_on' => ['nullable', 'date_format:Y-m-d'],
            'ends_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
            'create_default_account' => ['sometimes', 'boolean'],
        ];
    }
}
