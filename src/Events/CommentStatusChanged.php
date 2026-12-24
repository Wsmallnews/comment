<?php

namespace Wsmallnews\Comment\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Wsmallnews\Comment\Enums\CommentStatus;
use Wsmallnews\Comment\Models\Comment;

/** A comment moved from one status to another. */
class CommentStatusChanged implements ShouldDispatchAfterCommit
{
    public function __construct(
        public readonly Comment $comment,
        public readonly CommentStatus $from,
        public readonly CommentStatus $to,
    ) {}
}
