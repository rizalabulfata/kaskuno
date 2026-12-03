<?php

namespace App\Models;

use App\Enums\RetroEffects;
use App\Enums\ThemeId;
use App\Enums\WorkspacePermission;
use App\Enums\WorkspaceRole;
use App\Enums\WorkspaceType;
use App\Policies\WorkspacePolicy;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Http\Request;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property string $timezone
 * @property int $period_start_day
 * @property RetroEffects $retro_effects
 * @property ThemeId $theme
 * @property bool $hide_balance
 * @property Carbon|null $onboarded_at
 * @property int|null $current_workspace_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Workspace|null $currentWorkspace
 * @property-read Collection<int, Workspace> $workspaces
 * @property-read Collection<int, WorkspaceMember> $workspaceMemberships
 */
#[Fillable(['name', 'email', 'password', 'timezone', 'period_start_day', 'retro_effects', 'theme', 'hide_balance', 'current_workspace_id'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'period_start_day' => 'integer',
            'retro_effects' => RetroEffects::class,
            'theme' => ThemeId::class,
            'hide_balance' => 'boolean',
            'onboarded_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function currentWorkspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class, 'current_workspace_id');
    }

    /**
     * @return BelongsToMany<Workspace, $this>
     */
    public function workspaces(): BelongsToMany
    {
        return $this->belongsToMany(Workspace::class, 'workspace_members')
            ->withPivot(['role', 'invited_by', 'joined_at'])
            ->withTimestamps();
    }

    /**
     * @return HasMany<WorkspaceMember, $this>
     */
    public function workspaceMemberships(): HasMany
    {
        return $this->hasMany(WorkspaceMember::class);
    }

    public function personalWorkspace(): ?Workspace
    {
        return Workspace::query()
            ->where('owner_id', $this->id)
            ->where('type', WorkspaceType::Personal->value)
            ->first();
    }

    public function roleIn(Workspace $workspace): ?WorkspaceRole
    {
        $cacheKey = "{$this->id}:{$workspace->id}";
        $request = app()->bound('request') ? request() : null;

        if ($request instanceof Request) {
            /** @var array<string, WorkspaceRole|false> $cached */
            $cached = $request->attributes->get('_workspace_role_cache', []);
            if (array_key_exists($cacheKey, $cached)) {
                return $cached[$cacheKey] instanceof WorkspaceRole ? $cached[$cacheKey] : null;
            }
        }

        /** @var WorkspaceMember|null $membership */
        $membership = WorkspaceMember::query()
            ->where('workspace_id', $workspace->id)
            ->where('user_id', $this->id)
            ->first(['id', 'role']);

        $role = $membership?->role;

        if ($request instanceof Request) {
            /** @var array<string, WorkspaceRole|false> $cached */
            $cached = $request->attributes->get('_workspace_role_cache', []);
            $cached[$cacheKey] = $role ?? false;
            $request->attributes->set('_workspace_role_cache', $cached);
        }

        return $role;
    }

    public function hasWorkspacePermission(Workspace $workspace, WorkspacePermission $permission): bool
    {
        $role = $this->roleIn($workspace);

        return $role !== null && WorkspacePolicy::roleAllows($role, $permission);
    }
}
