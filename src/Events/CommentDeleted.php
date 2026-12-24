<?php

namespace Wsmallnews\Comment\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Wsmallnews\Comment\Models\Comment;

/** A comment was deleted; its replies are announced one event each. */
class CommentDeleted implements ShouldDispatchAfterCommit
{
    public function __construct(public readonly Comment $comment) {}
}
