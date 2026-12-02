<?php

namespace App\Workspaces\Templates;

use App\Enums\CategoryType;

final class OtherTemplate implements WorkspaceTemplate
{
    public function categories(): array
    {
        return [
            ['name' => 'Operasional', 'type' => CategoryType::Expense, 'icon' => 'tag', 'color' => '#2F7F79'],
            ['name' => 'Konsumsi', 'type' => CategoryType::Expense, 'icon' => 'tag', 'color' => '#B8442F'],
            ['name' => 'Lainnya', 'type' => CategoryType::Expense, 'icon' => 'tag', 'color' => '#6B5A48'],
            ['name' => 'Pemasukan', 'type' => CategoryType::Income, 'icon' => 'wallet', 'color' => '#2F7F79'],
            ['name' => 'Lainnya', 'type' => CategoryType::Income, 'icon' => 'tag', 'color' => '#6B5A48'],
        ];
    }

    public function defaultAccountName(): string
    {
        return 'Kas Bersama';
    }
}
