<?php

namespace Wsmallnews\Comment\Livewire\Concerns;

use Filament\Actions\Action;
use Filament\Forms;
use Wsmallnews\Comment\Enums\CommentStatus;
use Wsmallnews\Comment\Models\Comment;
use Wsmallnews\Comment\Services\CommentService;
use Wsmallnews\Support\Filament\Actions\ActionComponents;

/**
 * The moderation actions of the panel comment components: reply as the panel user, delete, audit.
 * They live here and only here: a front-end component never carries them.
 */
trait ManagesComments
{
    use CommentAction;

    public function filamentCommentAction(): Action
    {
        return $this->composeCommentAction(Action::make('filamentComment'), reply: false);
    }

    public function filamentReplyAction(): Action
    {
        return $this->composeCommentAction(Action::make('filamentReply')->link(), reply: true);
    }

    public function filamentDeleteAction(): Action
    {
        return ActionComponents::deleteAction('filamentDelete')
            ->modalDescription(__('sn-comment::comment.comment_resource.action.delete_description'))
            ->action(function (Action $action, array $arguments): void {
                $comment = $this->managementTarget($arguments);

                if ($comment === null) {
                    // failure() only records the outcome of an action; halt() is what stops it.
                    $action->failure();
                    $action->halt();
                }

                app(CommentService::class)->delete($comment);

                $this->dispatch('sn-comment-deleted-' . ($comment->parent_id ?? 0), commentId: $comment->getKey());

                $action->success();
            });
    }

    public function filamentStatusAction(): Action
    {
        return Action::make('filamentStatus')
            ->label(__('sn-comment::comment.action.audit_status_action'))
            ->modalHeading(__('sn-comment::comment.action.audit_status_action_heading'))
            ->successNotificationTitle(__('sn-comment::comment.action.audit_status_action_success_notification_title'))
            ->defaultColor('info')
            ->schema(fn (array $arguments): array => [
                Forms\Components\Radio::make('status')
                    ->label(__('sn-comment::comment.status'))
                    ->options(CommentStatus::class)
                    ->default($this->managementTarget($arguments)?->status ?? CommentStatus::Normal)
                    ->inline()
                    ->required(),
            ])
            ->action(function (Action $action, array $arguments, array $data): void {
                $comment = $this->managementTarget($arguments);

                if ($comment === null) {
                    // failure() only records the outcome of an action; halt() is what stops it.
                    $action->failure();
                    $action->halt();
                }

                $status = CommentStatus::tryFrom((string) ($data['status'] ?? '')) ?? $comment->status;

                app(CommentService::class)->changeStatus($comment, $status);

                $this->dispatch('sn-comment-status-changed-' . $comment->getKey(), commentId: $comment->getKey());

                $action->success();
            });
    }

    /**
     * The comment a management action acts on: the one this component shows, or the key
     * the client sent, looked up inside this component's anchor.
     */
    private function managementTarget(array $arguments): ?Comment
    {
        if (property_exists($this, 'comment') && $this->comment instanceof Comment) {
            return $this->comment;
        }

        return $this->findComment($arguments['key'] ?? null);
    }
}
