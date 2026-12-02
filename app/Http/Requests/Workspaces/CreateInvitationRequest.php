<?php

namespace App\Http\Requests\Workspaces;

use App\Enums\WorkspaceRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateInvitationRequest extends FormRequest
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
            'role' => ['required', Rule::in([
                WorkspaceRole::Admin->value,
                WorkspaceRole::Member->value,
                WorkspaceRole::Viewer->value,
            ])],
            'email' => ['nullable', 'email', 'max:255'],
            'expires_in_days' => ['nullable', 'integer', 'min:1', 'max:30'],
            'max_uses' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
