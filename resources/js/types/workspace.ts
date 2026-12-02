export type WorkspaceType = 'personal' | 'family' | 'group' | 'event' | 'other';

export type WorkspaceRole = 'owner' | 'admin' | 'member' | 'viewer';

export type WorkspacePermission =
    | 'view'
    | 'create_transaction'
    | 'edit_own_transaction'
    | 'edit_others_transaction'
    | 'manage_resources'
    | 'manage_members'
    | 'change_roles'
    | 'manage_settings'
    | 'manage_ownership'
    | 'leave';

export type WorkspaceSummary = {
    id: number;
    name: string;
    type: WorkspaceType;
    icon: string;
    color: string;
    role: WorkspaceRole;
};

export type CurrentWorkspace = WorkspaceSummary & {
    member_count: number;
    permissions: WorkspacePermission[];
};
