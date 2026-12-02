<?php

namespace App\Workspaces\Templates;

use App\Enums\CategoryType;

interface WorkspaceTemplate
{
    /**
     * @return list<array{name: string, type: CategoryType, icon: string, color: string}>
     */
    public function categories(): array;

    public function defaultAccountName(): ?string;
}
