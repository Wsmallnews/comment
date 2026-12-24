<?php

namespace Wsmallnews\Comment\Livewire\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\WithoutUrlPagination;
use Wsmallnews\Support\Livewire\Concerns\CanPagination;

/**
 * A paged list of comments: the query behind it and the events that start it
 * over from page one. The front-end list and the panel list are both built on it.
 */
trait ListsComments
{
    use CanPagination;
    use WithoutUrlPagination;

    /** Parent comment id; 0 lists the top-level comments. */
    #[Locked]
    public int $parentId = 0;

    /** Whether the replies are shown; the parent comment component flips it. */
    public bool $loadChildren = false;

    /** Restrict the list to these comment ids (the related-comments modal passes the root of a thread). */
    #[Locked]
    public array $ids = [];

    /** Heading of the empty state; null shows the translation. */
    #[Locked]
    public ?string $emptyLabel = null;

    /** Second line of the empty state; null shows the translation. */
    #[Locked]
    public ?string $emptyTipLabel = null;

    public function getEmptyLabel(): ?string
    {
        return $this->emptyLabel ?? __('sn-comment::comment.no_comments');
    }

    public function getEmptyTipLabel(): ?string
    {
        return $this->emptyTipLabel ?? __('sn-comment::comment.no_comments_description');
    }

    #[On('sn-comment-created')]
    public function onCommentCreated(): void
    {
        $this->resetPage($this->pageName);
    }

    #[On('sn-comment-replied-{parentId}')]
    public function onCommentReplied(): void
    {
        $this->resetPage($this->pageName);
    }

    #[On('sn-comment-deleted-{parentId}')]
    public function onCommentDeleted(): void
    {
        $this->resetPage($this->pageName);
    }

    /** The paged list: anchor, visibility, content, ids, then the tree level. */
    protected function commentListQuery(): Builder
    {
        $query = $this->commentQueryContext($this->commentQuery())
            ->with('commentContent')
            ->when($this->ids !== [], fn (Builder $query): Builder => $query->whereIn('id', $this->ids));

        if ($this->parentId === 0) {
            $query = $this->applyListCounts($query);
        }

        return $this->applyListVisibility($query)
            ->where('parent_id', $this->parentId)
            ->orderBy('id', 'desc');
    }

    /** Counts carried by a top-level list; only top-level comments can have replies. */
    protected function applyListCounts(Builder $query): Builder
    {
        return $query;
    }

    /** Visibility of the rows; the front-end lists override it with the viewer's status scope. */
    protected function applyListVisibility(Builder $query): Builder
    {
        return $query;
    }
}
