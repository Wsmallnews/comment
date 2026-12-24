<?php

namespace Wsmallnews\Comment\Livewire\Components;

use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Notifications\Notification;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Wsmallnews\Comment\Livewire\Concerns\CommentAction;
use Wsmallnews\Comment\Models\Comment as CommentModel;

class Comment extends Base implements HasActions, HasSchemas
{
    use CommentAction;
    use InteractsWithActions;
    use InteractsWithSchemas;

    /** The comment on screen; it is handed over at mount and never taken from the client again. */
    #[Locked]
    public CommentModel $comment;

    /** Whether the replies are shown. */
    public bool $loadChildren = false;

    /** Reply count aggregated by the parent's top-level list; null falls back to one query. */
    #[Locked]
    public ?int $initialRepliesCount = null;

    /** Replies visible to the viewer in this request; null until resolved. */
    protected ?int $visibleRepliesCount = null;

    public function startLoadChildren(): void
    {
        $this->loadChildren = true;
    }

    public function hiddenChildren(): void
    {
        $this->loadChildren = false;
    }

    /** Replies the viewer may see under this comment, counted from the rows instead of a stored counter. */
    public function visibleRepliesCount(): int
    {
        if ($this->visibleRepliesCount !== null) {
            return $this->visibleRepliesCount;
        }

        if ($this->initialRepliesCount !== null) {
            return $this->visibleRepliesCount = $this->initialRepliesCount;
        }

        return $this->visibleRepliesCount = $this->comment->replies()->visibleTo($this->getAuthUser())->count();
    }

    /** After a mutation the aggregated count may be stale, so the next read queries once. */
    protected function resetRepliesCount(): void
    {
        $this->visibleRepliesCount = null;
        $this->initialRepliesCount = null;
    }

    #[On('sn-comment-replied-{comment.id}')]
    public function onCommentReplied(): void
    {
        // 有新的子评论时刷新计数并默认展开子评论
        $this->comment->refresh();
        $this->resetRepliesCount();

        $this->startLoadChildren();
    }

    #[On('sn-comment-deleted-{comment.id}')]
    public function onCommentDeleted(): void
    {
        $this->comment->refresh();
        $this->resetRepliesCount();

        // 可见的子评论全部删除时，收起子评论列表
        if ($this->visibleRepliesCount() <= 0) {
            $this->hiddenChildren();
        }
    }

    #[On('sn-comment-status-changed-{comment.id}')]
    public function onStatusChanged(): void
    {
        $this->comment->refresh();
        $this->resetRepliesCount();
    }

    public function toggleLike(): void
    {
        if (! $this->hasAuthUser()) {
            Notification::make()
                ->title(__('sn-comment::comment.like_failed'))
                ->body(__('sn-comment::comment.login_required'))
                ->danger()->send();

            return;
        }

        // 喜欢评论
        $this->getAuthUser()->toggleLike($this->comment);

        // 刷新 model
        $this->comment->refresh();

        // 附加喜欢状态
        $this->getAuthUser()->attachLikeStatus($this->comment);
    }

    public function render()
    {
        return view('sn-comment::livewire.components.comment');
    }
}
