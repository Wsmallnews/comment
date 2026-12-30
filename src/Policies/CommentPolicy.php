<?php

namespace Wsmallnews\Comment\Policies;

use Wsmallnews\Support\Policies\PanelResourcePolicy;

/**
 * CommentResource policy. Front-end commenting uses identity and business
 * rules directly, so this policy only checks the active resource permission.
 */
class CommentPolicy extends PanelResourcePolicy
{
    /** Audit: move a comment between normal, unaudited, hidden and rejected. */
    public function audit($user): bool
    {
        return $this->allows($user, 'audit');
    }
}
