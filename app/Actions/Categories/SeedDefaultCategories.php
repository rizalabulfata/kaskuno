<?php

namespace App\Actions\Categories;

use App\Enums\CategoryType;
use App\Models\Category;
use App\Models\User;
use App\Models\Workspace;

final class SeedDefaultCategories
{
    /**
     * Seed default Indonesian categories for a workspace (idempotent).
     */
    public function handle(Workspace $workspace, ?User $actor = null): void
    {
        $expense = [
            ['name' => 'Makan & Minum', 'icon' => 'tag', 'color' => '#B8442F'],
            ['name' => 'Transportasi', 'icon' => 'tag', 'color' => '#2F7F79'],
            ['name' => 'Belanja', 'icon' => 'tag', 'color' => '#E0A526'],
            ['name' => 'Tagihan & Utilitas', 'icon' => 'tag', 'color' => '#7A4B7A'],
            ['name' => 'Hiburan', 'icon' => 'tag', 'color' => '#5B7F3A'],
            ['name' => 'Kesehatan', 'icon' => 'tag', 'color' => '#B8442F'],
            ['name' => 'Pendidikan', 'icon' => 'tag', 'color' => '#2F7F79'],
            ['name' => 'Rumah', 'icon' => 'tag', 'color' => '#6B5A48'],
            ['name' => 'Sosial & Donasi', 'icon' => 'tag', 'color' => '#5B7F3A'],
            ['name' => 'Cicilan', 'icon' => 'tag', 'color' => '#7A4B7A'],
            ['name' => 'Lainnya', 'icon' => 'tag', 'color' => '#6B5A48'],
        ];

        $income = [
            ['name' => 'Gaji', 'icon' => 'wallet', 'color' => '#2F7F79'],
            ['name' => 'Bonus', 'icon' => 'wallet', 'color' => '#5B7F3A'],
            ['name' => 'Usaha', 'icon' => 'wallet', 'color' => '#E0A526'],
            ['name' => 'Hadiah', 'icon' => 'wallet', 'color' => '#7A4B7A'],
            ['name' => 'Investasi', 'icon' => 'chart', 'color' => '#2F7F79'],
            ['name' => 'Lainnya', 'icon' => 'tag', 'color' => '#6B5A48'],
        ];

        $system = [
            ['name' => 'Penyesuaian Saldo', 'type' => CategoryType::Income, 'icon' => 'settings', 'color' => '#6B5A48'],
            ['name' => 'Penyesuaian Saldo', 'type' => CategoryType::Expense, 'icon' => 'settings', 'color' => '#6B5A48'],
            ['name' => 'Pinjaman Diterima', 'type' => CategoryType::Income, 'icon' => 'debt', 'color' => '#7A4B7A'],
            ['name' => 'Pinjaman Diberikan', 'type' => CategoryType::Expense, 'icon' => 'debt', 'color' => '#7A4B7A'],
            ['name' => 'Bayar Hutang', 'type' => CategoryType::Expense, 'icon' => 'debt', 'color' => '#7A4B7A'],
            ['name' => 'Terima Piutang', 'type' => CategoryType::Income, 'icon' => 'debt', 'color' => '#7A4B7A'],
        ];

        foreach ($expense as $index => $item) {
            $this->upsert($workspace, $actor, CategoryType::Expense, $item['name'], $item['icon'], $item['color'], false, $index);
        }

        foreach ($income as $index => $item) {
            $this->upsert($workspace, $actor, CategoryType::Income, $item['name'], $item['icon'], $item['color'], false, $index);
        }

        foreach ($system as $index => $item) {
            $this->upsert($workspace, $actor, $item['type'], $item['name'], $item['icon'], $item['color'], true, 100 + $index);
        }
    }

    private function upsert(
        Workspace $workspace,
        ?User $actor,
        CategoryType $type,
        string $name,
        string $icon,
        string $color,
        bool $isSystem,
        int $sortOrder,
    ): void {
        Category::query()->firstOrCreate(
            [
                'workspace_id' => $workspace->id,
                'type' => $type->value,
                'name' => $name,
            ],
            [
                'user_id' => $actor->id ?? $workspace->owner_id,
                'icon' => $icon,
                'color' => $color,
                'is_system' => $isSystem,
                'sort_order' => $sortOrder,
            ],
        );
    }
}
