<?php

namespace App\Workspaces\Templates;

use App\Enums\CategoryType;

final class FamilyTemplate implements WorkspaceTemplate
{
    public function categories(): array
    {
        return [
            ['name' => 'Belanja Dapur', 'type' => CategoryType::Expense, 'icon' => 'tag', 'color' => '#B8442F'],
            ['name' => 'Listrik/Air/Internet', 'type' => CategoryType::Expense, 'icon' => 'tag', 'color' => '#7A4B7A'],
            ['name' => 'Sekolah', 'type' => CategoryType::Expense, 'icon' => 'tag', 'color' => '#2F7F79'],
            ['name' => 'Kesehatan', 'type' => CategoryType::Expense, 'icon' => 'tag', 'color' => '#B8442F'],
            ['name' => 'Transport', 'type' => CategoryType::Expense, 'icon' => 'tag', 'color' => '#2F7F79'],
            ['name' => 'Hiburan', 'type' => CategoryType::Expense, 'icon' => 'tag', 'color' => '#5B7F3A'],
            ['name' => 'Uang Saku', 'type' => CategoryType::Expense, 'icon' => 'tag', 'color' => '#E0A526'],
            ['name' => 'Lainnya', 'type' => CategoryType::Expense, 'icon' => 'tag', 'color' => '#6B5A48'],
            ['name' => 'Pemasukan Keluarga', 'type' => CategoryType::Income, 'icon' => 'wallet', 'color' => '#2F7F79'],
            ['name' => 'Lainnya', 'type' => CategoryType::Income, 'icon' => 'tag', 'color' => '#6B5A48'],
        ];
    }

    public function defaultAccountName(): string
    {
        return 'Kas Keluarga';
    }
}
