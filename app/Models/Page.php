<?php

namespace App\Models;

use App\Models\Concerns\HasReactions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Page extends Model
{
    use HasReactions;
    protected $fillable = [
        'user_id',
        'type',
        'name',
        'slug',
        'description',
        'cover_image',
        'avatar',
        'privacy',
        'is_verified',
    ];

    protected function casts(): array
    {
        return [
            'is_verified' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    // Groups have their own model and membership lifecycle; they are not Pages.
    public const TYPES = ['page'];

    public const PRIVACY_TYPES = ['public'];

    public const ROLES = ['admin', 'moderator', 'member'];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function resolveRouteBinding($value, $field = null): ?self
    {
        return $this->newQuery()
            ->where($field ?? $this->getRouteKeyName(), $value)
            ->where('type', 'page')
            ->first();
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(PageMember::class);
    }

    public function admins(): HasMany
    {
        return $this->members()->where('role', 'admin');
    }

    public function moderators(): HasMany
    {
        return $this->members()->where('role', 'moderator');
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class, 'page_id')->latest();
    }

    public function memberRole(?User $user): ?string
    {
        if (! $user) {
            return null;
        }

        if ($this->user_id === $user->id) {
            return 'admin';
        }

        if ($this->relationLoaded('members')) {
            return $this->members->firstWhere('user_id', $user->id)?->role;
        }

        return $this->members()->where('user_id', $user->id)->value('role');
    }

    public function isMember(?User $user): bool
    {
        return $this->memberRole($user) !== null;
    }

    public function canManage(?User $user): bool
    {
        $role = $this->memberRole($user);

        return in_array($role, ['admin', 'moderator'], true);
    }

    public function isAdmin(?User $user): bool
    {
        return $this->memberRole($user) === 'admin';
    }

    public function scopeVisibleTo(Builder $query, ?User $viewer): Builder
    {
        return $query->where('type', 'page');
    }

    public function canView(?User $viewer): bool
    {
        if ($this->type !== 'page') {
            return false;
        }

        if ($viewer !== null && $this->user_id !== $viewer->id) {
            $blocked = UserBlock::query()
                ->where(function (Builder $query) use ($viewer): void {
                    $query->where('user_id', $this->user_id)
                        ->where('blocked_user_id', $viewer->id);
                })
                ->orWhere(function (Builder $query) use ($viewer): void {
                    $query->where('user_id', $viewer->id)
                        ->where('blocked_user_id', $this->user_id);
                })
                ->exists();

            if ($blocked) {
                return false;
            }
        }

        return true;
    }

    public function isOwnedBy(User $user): bool
    {
        return $this->user_id === $user->id;
    }

    public function coverUrl(): ?string
    {
        if (! $this->cover_image) {
            return null;
        }

        if (str_starts_with($this->cover_image, 'http://') || str_starts_with($this->cover_image, 'https://')) {
            return $this->cover_image;
        }

        return asset($this->cover_image);
    }

    public function avatarUrl(): ?string
    {
        if (! $this->avatar) {
            return null;
        }

        if (str_starts_with($this->avatar, 'http://') || str_starts_with($this->avatar, 'https://')) {
            return $this->avatar;
        }

        return asset($this->avatar);
    }

    public function getRoleLabel(string $role): string
    {
        return match ($role) {
            'admin' => __('app.role_admin'),
            'moderator' => __('app.role_moderator'),
            'member' => __('app.role_member'),
            default => $role,
        };
    }

    public function getPrivacyLabel(string $privacy): string
    {
        return match ($privacy) {
            'public' => __('app.page_privacy_public'),
            'closed' => __('app.page_privacy_closed'),
            'private' => __('app.page_privacy_private'),
            default => $privacy,
        };
    }
}
