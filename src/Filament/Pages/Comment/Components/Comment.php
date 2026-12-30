<?php

namespace Wsmallnews\Comment\Filament\Pages\Comment\Components;

use Filament\Facades\Filament;
use Filament\Pages\BasePage;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Wsmallnews\Comment\Filament\Pages\Comment\Concerns\AuthorizesCommentPanelActions;
use Wsmallnews\Comment\Livewire\Concerns\ManagesComments;
use Wsmallnews\Comment\Models\Comment as CommentModel;
use Wsmallnews\Support\Contracts\HasSnIdentifiable;

class Comment extends BasePage
{
    use AuthorizesCommentPanelActions;
    use ManagesComments;

    /** The comment on screen; it is handed over at mount and never taken from the client again. */
    #[Locked]
    public CommentModel $comment;

    /** Reply count aggregated by the parent list; null falls back to one query. */
    #[Locked]
    public ?int $initialRepliesCount = null;

    public bool $loadChildren = false;

    /** Replies under this comment in this request; null until resolved. */
    protected ?int $repliesCount = null;

    protected string $view = 'sn-comment::filament.pages.comment.components.comment';

    public function mount(): void
    {
        static::authorizePanelPermission('viewAny', static::class, $this->getPanelPermissionOverrides());

        // 面板没有前端身份解析，操作人显式交给组件；不是可识别身份的面板用户仍可审核，只是不能以身份发言
        $user = Filament::auth()->user();

        if (! $this->hasAuthUser() && $user instanceof HasSnIdentifiable) {
            $this->authUser($user);
        }
    }

    public function startLoadChildren(): void
    {
        $this->loadChildren = true;
    }

    public function hiddenChildren(): void
    {
        $this->loadChildren = false;
    }

    /** Replies of this comment in every status; the panel tree lists them all. */
    public function repliesCount(): int
    {
        if ($this->repliesCount !== null) {
            return $this->repliesCount;
        }

        if ($this->initialRepliesCount !== null) {
            return $this->repliesCount = $this->initialRepliesCount;
        }

        return $this->repliesCount = $this->comment->replies()->count();
    }

    /** After a mutation the aggregated count may be stale, so the next read queries once. */
    protected function resetRepliesCount(): void
    {
        $this->repliesCount = null;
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

        // 子评论全部删除时，收起子评论列表（面板列出全部状态，所以按总数判断）
        if ($this->repliesCount() <= 0) {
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
            return;
        }

        // 喜欢评论
        $this->getAuthUser()->toggleLike($this->comment);

        // 刷新 model
        $this->comment->refresh();

        // 附加喜欢状态
        $this->getAuthUser()->attachLikeStatus($this->comment);
    }
}
