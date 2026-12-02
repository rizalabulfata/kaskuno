<?php

namespace App\Workspaces\Templates;

use App\Enums\CategoryType;

final class GroupTemplate implements WorkspaceTemplate
{
    public function categories(): array
    {
        return [
            ['name' => 'Sewa Lapangan', 'type' => CategoryType::Expense, 'icon' => 'tag', 'color' => '#2F7F79'],
            ['name' => 'Shuttlecock', 'type' => CategoryType::Expense, 'icon' => 'tag', 'color' => '#E0A526'],
            ['name' => 'Konsumsi', 'type' => CategoryType::Expense, 'icon' => 'tag', 'color' => '#B8442F'],
            ['name' => 'Turnamen', 'type' => CategoryType::Expense, 'icon' => 'tag', 'color' => '#7A4B7A'],
            ['name' => 'Lainnya', 'type' => CategoryType::Expense, 'icon' => 'tag', 'color' => '#6B5A48'],
            ['name' => 'Iuran Anggota', 'type' => CategoryType::Income, 'icon' => 'wallet', 'color' => '#2F7F79'],
            ['name' => 'Lainnya', 'type' => CategoryType::Income, 'icon' => 'tag', 'color' => '#6B5A48'],
        ];
    }

    public function defaultAccountName(): string
    {
        return 'Kas Bersama';
    }
}
