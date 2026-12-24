<?php

namespace Wsmallnews\Comment\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Wsmallnews\Comment\Models\Comment;

/** A comment was written; a reply is a created comment with a parent. */
class CommentCreated implements ShouldDispatchAfterCommit
{
    public function __construct(public readonly Comment $comment) {}
}
