<?php

namespace App\Actions\Workspaces;

use App\Enums\AccountType;
use App\Enums\CategoryType;
use App\Enums\WorkspaceType;
use App\Models\Account;
use App\Models\Category;
use App\Models\User;
use App\Models\Workspace;
use App\Workspaces\Templates\EventTemplate;
use App\Workspaces\Templates\FamilyTemplate;
use App\Workspaces\Templates\GroupTemplate;
use App\Workspaces\Templates\OtherTemplate;
use App\Workspaces\Templates\WorkspaceTemplate;

final class ApplyWorkspaceTemplate
{
    public function handle(Workspace $workspace, ?User $actor = null, bool $createDefaultAccount = false): void
    {
        $template = $this->resolveTemplate($workspace->type);
        $actorId = $actor->id ?? $workspace->owner_id;

        foreach ($template->categories() as $index => $item) {
            Category::query()->firstOrCreate(
                [
                    'workspace_id' => $workspace->id,
                    'type' => $item['type']->value,
                    'name' => $item['name'],
                ],
                [
                    'user_id' => $actorId,
                    'icon' => $item['icon'],
                    'color' => $item['color'],
                    'is_system' => false,
                    'sort_order' => $index,
                ],
            );
        }

        $system = [
            ['name' => 'Penyesuaian Saldo', 'type' => CategoryType::Income, 'icon' => 'settings', 'color' => '#6B5A48'],
            ['name' => 'Penyesuaian Saldo', 'type' => CategoryType::Expense, 'icon' => 'settings', 'color' => '#6B5A48'],
            ['name' => 'Pinjaman Diterima', 'type' => CategoryType::Income, 'icon' => 'debt', 'color' => '#7A4B7A'],
            ['name' => 'Pinjaman Diberikan', 'type' => CategoryType::Expense, 'icon' => 'debt', 'color' => '#7A4B7A'],
            ['name' => 'Bayar Hutang', 'type' => CategoryType::Expense, 'icon' => 'debt', 'color' => '#7A4B7A'],
            ['name' => 'Terima Piutang', 'type' => CategoryType::Income, 'icon' => 'debt', 'color' => '#7A4B7A'],
        ];

        foreach ($system as $index => $item) {
            Category::query()->firstOrCreate(
                [
                    'workspace_id' => $workspace->id,
                    'type' => $item['type']->value,
                    'name' => $item['name'],
                ],
                [
                    'user_id' => $actorId,
                    'icon' => $item['icon'],
                    'color' => $item['color'],
                    'is_system' => true,
                    'sort_order' => 100 + $index,
                ],
            );
        }

        if ($createDefaultAccount) {
            $accountName = $template->defaultAccountName();
            if ($accountName !== null && Account::query()->inWorkspace($workspace)->doesntExist()) {
                Account::query()->create([
                    'workspace_id' => $workspace->id,
                    'user_id' => $actorId,
                    'name' => $accountName,
                    'type' => AccountType::Cash,
                    'icon' => 'wallet',
                    'color' => $workspace->color ?: '#2F7F79',
                    'initial_balance' => 0,
                    'balance' => 0,
                    'include_in_total' => true,
                    'sort_order' => 0,
                ]);
            }
        }
    }

    private function resolveTemplate(WorkspaceType $type): WorkspaceTemplate
    {
        return match ($type) {
            WorkspaceType::Family => new FamilyTemplate,
            WorkspaceType::Group => new GroupTemplate,
            WorkspaceType::Event => new EventTemplate,
            default => new OtherTemplate,
        };
    }
}
