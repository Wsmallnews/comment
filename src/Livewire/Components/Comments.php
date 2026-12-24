<?php

namespace Wsmallnews\Comment\Livewire\Components;

use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Illuminate\Database\Eloquent\Builder;
use Wsmallnews\Comment\Exceptions\CommentException;
use Wsmallnews\Comment\Livewire\Concerns\CommentAction;
use Wsmallnews\Comment\Livewire\Concerns\ListsComments;
use Wsmallnews\Support\Livewire\Concerns\CanBeContained;

class Comments extends Base implements HasActions, HasSchemas
{
    use CanBeContained;
    use CommentAction;
    use InteractsWithActions;
    use InteractsWithSchemas;
    use ListsComments;

    /** A front-end comment tree always hangs on a subject. */
    public function mount(): void
    {
        if ($this->commentable === null) {
            throw new CommentException('A front-end comment list must be anchored on a commentable model.');
        }
    }

    /** Visitors see published comments, plus their own comments still waiting for review or rejected. */
    protected function applyListVisibility(Builder $query): Builder
    {
        return $query->visibleTo($this->getAuthUser());
    }

    /** The expand count follows the same visibility as the rows. */
    protected function applyListCounts(Builder $query): Builder
    {
        return $query->withRepliesCount($this->getAuthUser());
    }

    public function render()
    {
        $pagination = $this->snPaginate($this->commentListQuery());
        $comments = $pagination->items;

        $this->hasAuthUser() && $this->getAuthUser()->attachLikeStatus($comments);

        return view('sn-comment::livewire.components.comments', [
            'comments' => $comments,
            'pagination' => $pagination,
        ]);
    }
}
