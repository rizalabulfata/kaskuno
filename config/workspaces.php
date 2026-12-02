<?php

return [
    'max_per_user' => (int) env('WORKSPACE_MAX_PER_USER', 10),
    'max_members' => (int) env('WORKSPACE_MAX_MEMBERS', 50),
    'invite_ttl_days' => (int) env('WORKSPACE_INVITE_TTL_DAYS', 7),
    'max_active_invites' => (int) env('WORKSPACE_MAX_ACTIVE_INVITES', 10),
];
