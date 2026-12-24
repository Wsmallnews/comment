<?php

namespace Wsmallnews\Comment\Livewire\Concerns;

use Livewire\Attributes\Locked;

trait CanAddComment
{
    /** Whether a top-level comment may be written from this component; enforced again when the action runs. */
    #[Locked]
    public bool $canAddComment = true;

    /** Whether replies may be written from this component; enforced again when the action runs. */
    #[Locked]
    public bool $canReply = true;
}
