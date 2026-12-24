<?php

namespace Wsmallnews\Comment\Observers;

use Wsmallnews\Comment\Enums\CommentStatus;
use Wsmallnews\Comment\Events\CommentCreated;
use Wsmallnews\Comment\Events\CommentDeleted;
use Wsmallnews\Comment\Events\CommentRestored;
use Wsmallnews\Comment\Events\CommentStatusChanged;
use Wsmallnews\Comment\Models\Comment;

/**
 * Answers every comment write, whatever its path: takes the replies along with their root
 * comment and announces the domain events after the transaction commits.
 */
class CommentObserver
{
    public function created(Comment $comment): void
    {
        event(new CommentCreated($comment));
    }

    public function updated(Comment $comment): void
    {
        if (! $comment->wasChanged('status')) {
            return;
        }

        $from = CommentStatus::tryFrom((string) $comment->getOriginal('status'));
        $to = $comment->status;

        if ($from === null || $from === $to) {
            return;
        }

        event(new CommentStatusChanged($comment, $from, $to));
    }

    public function deleting(Comment $comment): void
    {
        $force = $comment->isForceDeleting();

        if ($force) {
            $comment->commentContent()->delete();
        }

        // Replies never carry replies of their own: the tree is two levels deep.
        if ($comment->parent_id) {
            return;
        }

        if ($force) {
            // Force deletion must sweep already trashed replies as well.
            $comment->replies()->withTrashed()->get()->each(function (Comment $reply): void {
                $reply->forceDelete();
            });

            return;
        }

        // A reply that went with its root comes back with it; one removed on its own stays removed.
        $comment->replies->each(function (Comment $reply): void {
            $reply->forceFill([
                'options' => [...($reply->options ?? []), Comment::REPLY_REMOVED_WITH_ROOT => true],
            ])->save();

            $reply->delete();
        });
    }

    public function deleted(Comment $comment): void
    {
        event(new CommentDeleted($comment));
    }

    public function restored(Comment $comment): void
    {
        event(new CommentRestored($comment));

        if ($comment->parent_id) {
            return;
        }

        $comment->replies()->onlyTrashed()->get()
            ->filter(fn (Comment $reply): bool => (bool) ($reply->options[Comment::REPLY_REMOVED_WITH_ROOT] ?? false))
            ->each(function (Comment $reply): void {
                $options = $reply->options;

                unset($options[Comment::REPLY_REMOVED_WITH_ROOT]);

                $reply->forceFill(['options' => $options])->save();

                $reply->restore();
            });
    }
}
