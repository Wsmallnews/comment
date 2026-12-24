<?php

namespace Wsmallnews\Comment\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Wsmallnews\Comment\Models\Comment;

/** A deleted comment was restored. */
class CommentRestored implements ShouldDispatchAfterCommit
{
    public function __construct(public readonly Comment $comment) {}
}
