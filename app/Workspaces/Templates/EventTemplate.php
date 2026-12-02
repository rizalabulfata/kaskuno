<?php

namespace App\Workspaces\Templates;

use App\Enums\CategoryType;

final class EventTemplate implements WorkspaceTemplate
{
    public function categories(): array
    {
        return [
            ['name' => 'Venue', 'type' => CategoryType::Expense, 'icon' => 'tag', 'color' => '#2F7F79'],
            ['name' => 'Katering', 'type' => CategoryType::Expense, 'icon' => 'tag', 'color' => '#B8442F'],
            ['name' => 'Dekorasi', 'type' => CategoryType::Expense, 'icon' => 'tag', 'color' => '#E0A526'],
            ['name' => 'Dokumentasi', 'type' => CategoryType::Expense, 'icon' => 'tag', 'color' => '#7A4B7A'],
            ['name' => 'Transport', 'type' => CategoryType::Expense, 'icon' => 'tag', 'color' => '#5B7F3A'],
            ['name' => 'Lainnya', 'type' => CategoryType::Expense, 'icon' => 'tag', 'color' => '#6B5A48'],
            ['name' => 'Sponsor', 'type' => CategoryType::Income, 'icon' => 'wallet', 'color' => '#2F7F79'],
            ['name' => 'Tiket', 'type' => CategoryType::Income, 'icon' => 'wallet', 'color' => '#5B7F3A'],
            ['name' => 'Lainnya', 'type' => CategoryType::Income, 'icon' => 'tag', 'color' => '#6B5A48'],
        ];
    }

    public function defaultAccountName(): string
    {
        return 'Kas Acara';
    }
}
