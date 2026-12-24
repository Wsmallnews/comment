<?php

namespace Wsmallnews\Comment\Policies;

use Spatie\Permission\Exceptions\PermissionDoesNotExist;
use Wsmallnews\Comment\Models\Comment;

/**
 * Who may write, remove and audit comments. Grants use Shield/Spatie permission names when the
 * user supports them, and fall back to the package defaults otherwise. Front-end commenting
 * only needs a signed-in identity; panel moderation is driven by the permission nodes.
 */
class CommentPolicy
{
    /**
     * Policy abilities mapped to their Shield permission names. `create` is intentionally absent:
     * front-end commenting only requires an identity and the component's own switches.
     *
     * @var array<string, string>
     */
    protected const PERMISSIONS = [
        'viewAny' => 'view_any_comment',
        'view' => 'view_comment',
        'delete' => 'delete_comment',
        'deleteAny' => 'delete_any_comment',
        'audit' => 'audit_comment',
        'restore' => 'restore_comment',
        'restoreAny' => 'restore_any_comment',
    ];

    public function viewAny($user): bool
    {
        return $this->allows($user, 'viewAny');
    }

    public function view($user, Comment $comment): bool
    {
        return $this->allows($user, 'view');
    }

    /** Writing needs an identity; which identity may comment on a given subject is the host's call. */
    public function create($user, ?object $commentable = null): bool
    {
        return $user !== null;
    }

    public function delete($user, Comment $comment): bool
    {
        return $this->owns($user, $comment) || $this->allows($user, 'delete');
    }

    public function deleteAny($user): bool
    {
        return $this->allows($user, 'deleteAny');
    }

    /** Audit: move a comment between normal, unaudited, hidden and rejected. */
    public function audit($user): bool
    {
        return $this->allows($user, 'audit');
    }

    public function restore($user, Comment $comment): bool
    {
        return $this->allows($user, 'restore');
    }

    public function restoreAny($user): bool
    {
        return $this->allows($user, 'restoreAny');
    }

    /** Comments are records of what was said; they are never purged through the panel. */
    public function forceDelete($user, Comment $comment): bool
    {
        return false;
    }

    public function forceDeleteAny($user): bool
    {
        return false;
    }

    /**
     * Check the Shield permission when the user exposes Spatie's permission API; a missing
     * permission or a missing permission table denies instead of reopening the defaults.
     */
    protected function allows($user, string $ability): bool
    {
        if ($user === null) {
            return false;
        }

        $permission = static::PERMISSIONS[$ability] ?? null;

        if ($permission !== null && is_in_panel() && method_exists($user, 'checkPermissionTo')) {
            try {
                return (bool) $user->checkPermissionTo($permission);
            } catch (PermissionDoesNotExist) {
                return false;
            }
        }

        return $this->defaultAllows($user, $ability);
    }

    /** Package defaults for hosts without a permission package or a seeded Shield install. */
    protected function defaultAllows($user, string $ability): bool
    {
        return match ($ability) {
            'viewAny', 'view' => true,
            'delete', 'deleteAny', 'audit', 'restore', 'restoreAny' => $this->moderates($user),
            default => false,
        };
    }

    protected function moderates($user): bool
    {
        return $user !== null && is_in_panel();
    }

    protected function owns($user, Comment $comment): bool
    {
        return $user !== null
            && $comment->commenter_type === $user->getMorphClass()
            && (string) $comment->commenter_id === (string) $user->getKey();
    }
}
