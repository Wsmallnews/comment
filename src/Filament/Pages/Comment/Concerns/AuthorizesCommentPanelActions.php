<?php

namespace Wsmallnews\Comment\Filament\Pages\Comment\Concerns;

use Filament\Actions\Action;
use Wsmallnews\Support\Filament\Concerns\AuthorizesPanelActions;
use Wsmallnews\Support\Filament\Concerns\HasPanelPermissionPartition;

/**
 * Panel comment action authorization. Actions belong to the comment permission
 * group; the host passes its permission partition through the shared
 * permissionPartition property (widgets use main, pages/resources pass their
 * registration partition).
 */
trait AuthorizesCommentPanelActions
{
    use AuthorizesPanelActions;
    use HasPanelPermissionPartition;

    public static function getPermissionGroup(): string
    {
        return 'comment';
    }

    protected function getPanelActionAbility(Action $action): ?string
    {
        return match ($action->getName()) {
            'filamentComment', 'filamentReply' => 'create',
            'filamentDelete' => 'delete',
            'filamentStatus' => 'audit',
            default => null,
        };
    }
}
