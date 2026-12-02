<?php

namespace Tests\Unit;

use App\Enums\WorkspacePermission;
use App\Enums\WorkspaceRole;
use App\Policies\WorkspacePolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class WorkspacePolicyTest extends TestCase
{
    /**
     * @return array<string, array{WorkspaceRole, WorkspacePermission, bool}>
     */
    public static function permissionMatrixProvider(): array
    {
        $matrix = [
            WorkspacePermission::View->value => [true, true, true, true],
            WorkspacePermission::CreateTransaction->value => [true, true, true, false],
            WorkspacePermission::EditOwnTransaction->value => [true, true, true, false],
            WorkspacePermission::EditOthersTransaction->value => [true, true, false, false],
            WorkspacePermission::ManageResources->value => [true, true, false, false],
            WorkspacePermission::ManageMembers->value => [true, true, false, false],
            WorkspacePermission::ChangeRoles->value => [true, true, false, false],
            WorkspacePermission::ManageSettings->value => [true, true, false, false],
            WorkspacePermission::ManageOwnership->value => [true, false, false, false],
            WorkspacePermission::Leave->value => [false, true, true, true],
        ];

        $roles = [
            WorkspaceRole::Owner,
            WorkspaceRole::Admin,
            WorkspaceRole::Member,
            WorkspaceRole::Viewer,
        ];

        $cases = [];
        foreach (WorkspacePermission::cases() as $permission) {
            $expectedRow = $matrix[$permission->value];
            foreach ($roles as $idx => $role) {
                $cases["{$role->value}:{$permission->value}"] = [$role, $permission, $expectedRow[$idx]];
            }
        }

        return $cases;
    }

    #[DataProvider('permissionMatrixProvider')]
    public function test_permission_matrix_matches_specification(
        WorkspaceRole $role,
        WorkspacePermission $permission,
        bool $expected,
    ): void {
        $this->assertSame($expected, WorkspacePolicy::roleAllows($role, $permission));
    }
}
