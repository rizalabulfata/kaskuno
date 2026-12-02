<?php

namespace App\Enums;

enum WorkspacePermission: string
{
    case View = 'view';
    case CreateTransaction = 'create_transaction';
    case EditOwnTransaction = 'edit_own_transaction';
    case EditOthersTransaction = 'edit_others_transaction';
    case ManageResources = 'manage_resources';
    case ManageMembers = 'manage_members';
    case ChangeRoles = 'change_roles';
    case ManageSettings = 'manage_settings';
    case ManageOwnership = 'manage_ownership';
    case Leave = 'leave';
}
