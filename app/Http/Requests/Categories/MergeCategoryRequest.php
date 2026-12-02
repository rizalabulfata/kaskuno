<?php

namespace App\Http\Requests\Categories;

use App\Models\Workspace;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MergeCategoryRequest extends FormRequest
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
            'target_category_id' => [
                'required',
                'integer',
                Rule::exists('categories', 'id')->where('workspace_id', $workspaceId),
            ],
        ];
    }
}
