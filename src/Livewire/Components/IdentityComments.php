<?php

namespace Wsmallnews\Comment\Livewire\Components;

use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Notifications\Notification;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Support\Enums\Width;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;
use Livewire\WithoutUrlPagination;
use Wsmallnews\Comment\Models\Comment as CommentModel;
use Wsmallnews\Support\Livewire\Concerns\CanBeContained;
use Wsmallnews\Support\Livewire\Concerns\CanPagination;
use Wsmallnews\Support\Livewire\Concerns\HasAuth;

/**
 * Flat list of comments an identity is part of: either the comments it wrote, or the
 * replies addressed to it. Rows carry no hierarchy; every row can open its thread in a modal.
 */
class IdentityComments extends Base implements HasActions, HasSchemas
{
    use CanBeContained;
    use CanPagination;
    use HasAuth;
    use InteractsWithActions;
    use InteractsWithSchemas;
    use WithoutUrlPagination;

    public const TAB_COMMENTER = 'commenter';

    public const TAB_BE_REPLYER = 'beReplyer';

    public const TABS = [
        self::TAB_COMMENTER,
        self::TAB_BE_REPLYER,
    ];

    /** The identity the list is anchored on. */
    #[Locked]
    public Model $identity;

    /** Which side of the identity the list is anchored on: comments it wrote, or replies addressed to it. */
    public string $tab = self::TAB_COMMENTER;

    /** Whether the list crosses every partition of the site. */
    #[Locked]
    public bool $allPartitions = false;

    /** Heading of the empty state; null shows the translation. */
    #[Locked]
    public ?string $emptyLabel = null;

    /** Second line of the empty state; null shows the translation. */
    #[Locked]
    public ?string $emptyTipLabel = null;

    public function switchTab(string $tab): void
    {
        if (! in_array($tab, self::TABS, true) || $tab === $this->tab) {
            return;
        }

        $this->tab = $tab;
        $this->resetPage($this->pageName);
    }

    public function getEmptyLabel(): ?string
    {
        return $this->emptyLabel ?? __('sn-comment::comment.no_comments');
    }

    public function getEmptyTipLabel(): ?string
    {
        return $this->emptyTipLabel ?? __('sn-comment::comment.no_comments_description');
    }

    public function toggleLike(int $commentId): void
    {
        if (! $this->hasAuthUser()) {
            Notification::make()
                ->title(__('sn-comment::comment.like_failed'))
                ->body(__('sn-comment::comment.login_required'))
                ->danger()->send();

            return;
        }

        $comment = $this->findListedComment($commentId);

        if ($comment === null) {
            return;
        }

        // 喜欢评论；列表重渲染时会重新查询并附加喜欢状态
        $this->getAuthUser()->toggleLike($comment);
    }

    /** Full content of one row, for long text and rich content. */
    public function viewContentAction(): Action
    {
        return Action::make('viewContent')
            ->label(__('sn-comment::comment.flat_list.view_content'))
            ->modalHeading(__('sn-comment::comment.flat_list.view_content'))
            ->modalWidth(Width::TwoExtraLarge)
            ->modalSubmitAction(false)
            ->modalCancelActionLabel(__('sn-comment::comment.flat_list.close'))
            ->modalContent(function (array $arguments) {
                return view('sn-comment::livewire.components.identity-comments.comment-content-modal', [
                    'comment' => $this->findListedComment($arguments['id'] ?? null),
                ]);
            });
    }

    /**
     * The subject-anchored comment tree the row belongs to: the root of a reply, or the row
     * itself when it is already top-level. A removed subject degrades to the single row, read-only.
     */
    public function viewDetailAction(): Action
    {
        return Action::make('viewDetail')
            ->label(__('sn-comment::comment.flat_list.view_detail'))
            ->modalHeading(__('sn-comment::comment.flat_list.detail_heading'))
            ->modalWidth(Width::ThreeExtraLarge)
            ->modalSubmitAction(false)
            ->modalCancelActionLabel(__('sn-comment::comment.flat_list.close'))
            ->modalContent(function (array $arguments) {
                $comment = $this->findListedComment($arguments['id'] ?? null);

                $root = $comment === null
                    ? null
                    : ($comment->parent_id
                        ? CommentModel::query()
                            ->visibleTo($this->getAuthUser())
                            ->with(['commentable', 'commentContent'])
                            ->find($comment->parent_id)
                        : $comment);

                return view('sn-comment::livewire.components.identity-comments.comment-detail-modal', [
                    'comment' => $comment,
                    'root' => $root,
                    'authUser' => $this->getAuthUser(),
                ]);
            });
    }

    /** Paged flat rows of the identity: no hierarchy, only what the current viewer may see. */
    protected function commentsQuery(): Builder
    {
        $query = ($this->tab === self::TAB_BE_REPLYER
                ? $this->identity->beReplyerComments()->getQuery()
                : $this->identity->comments()->getQuery())
            ->siteContext($this->allPartitions ? null : $this->partition())
            ->with(['commentable', 'commentContent'])
            ->visibleTo($this->getAuthUser());

        return $query->orderBy('id', 'desc');
    }

    /** The one way a row action finds its comment again: inside this list's anchor and visibility only. */
    protected function findListedComment(int | string | null $id): ?CommentModel
    {
        return blank($id) ? null : $this->commentsQuery()->find($id);
    }

    public function render()
    {
        $pagination = $this->snPaginate($this->commentsQuery());
        $comments = $pagination->items;

        $this->hasAuthUser() && $this->getAuthUser()->attachLikeStatus($comments);

        return view('sn-comment::livewire.components.identity-comments', [
            'comments' => $comments,
            'pagination' => $pagination,
        ]);
    }
}
