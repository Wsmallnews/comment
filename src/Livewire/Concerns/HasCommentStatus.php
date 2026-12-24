<?php

namespace Wsmallnews\Comment\Livewire\Concerns;

use Livewire\Attributes\Locked;
use Wsmallnews\Comment\Enums\CommentStatus;

trait HasCommentStatus
{
    /** Status a comment written from this component starts under; null follows `sn.comment.default_status`. */
    #[Locked]
    public ?CommentStatus $commentStatus = null;
}
