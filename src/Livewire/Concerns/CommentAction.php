<?php

namespace Wsmallnews\Comment\Livewire\Concerns;

use Filament\Actions\Action;
use Filament\Forms;
use Filament\Schemas\Components\Component;
use Filament\Support\Enums\Width;
use Illuminate\Auth\Access\Gate;
use Illuminate\Contracts\Auth\Access\Gate as GateContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;
use Wsmallnews\Comment\Enums\CommentStatus;
use Wsmallnews\Comment\Models\Comment;
use Wsmallnews\Comment\Services\CommentService;
use Wsmallnews\Comment\Support\Utils;
use Wsmallnews\Support\Enums\ContentType;
use Wsmallnews\Support\Filament\Forms\FormComponents;
use Wsmallnews\Support\Livewire\Concerns\HasAuth;
use Wsmallnews\Support\Livewire\Concerns\HasContentType;
use Wsmallnews\Support\Support\Utils as SupportUtils;

/**
 * The subject anchor of a comment component and the two front-end actions that write through it:
 * a component reads, and finds a row again, only inside its own anchor.
 */
trait CommentAction
{
    use CanAddComment;
    use HasAuth;
    use HasCommentStatus;
    use HasContentType;

    /** Subject of the comments; a list anchored on it reads all of them and writes into its data space. */
    #[Locked]
    public ?Model $commentable = null;

    /** The editor follows the comment package default unless the component sets a type. */
    protected function defaultContentType(): ContentType
    {
        return Utils::getDefaultContentType();
    }

    public function commentAction(): Action
    {
        return $this->composeCommentAction(Action::make('comment'), reply: false)->databaseTransaction();
    }

    public function replyAction(): Action
    {
        return $this->composeCommentAction(Action::make('reply')->link(), reply: true)->databaseTransaction();
    }

    /** The query every read of this component starts from, chosen by its anchor. */
    protected function commentQuery(): Builder
    {
        return $this->commentable !== null
            ? $this->commentable->comments()->getQuery()
            : Utils::getCommentModel()::query();
    }

    /**
     * The data space of that query: a subject already pins its own records, so its relation
     * carries the tenant rule alone; an anchorless list reads the data space it is given.
     */
    protected function commentQueryContext(Builder $query): Builder
    {
        return $this->commentable !== null
            ? $query
            : $query->siteContext($this->contextPartition());
    }

    /** Partition an anchorless list reads; the list components override it, null means every partition. */
    protected function contextPartition(): ?string
    {
        return null;
    }

    /** The one way a row action finds its comment again: inside the anchor of this component only. */
    protected function findComment(int | string | null $key): ?Comment
    {
        return blank($key) ? null : $this->commentQueryContext($this->commentQuery())->find($key);
    }

    /** The Gate of whoever is signed in; a guest resolves to null, which denies every ability. */
    protected function gate(): Gate
    {
        // Gate::forUser() replaces the resolver of the shared singleton: the clone keeps the acting
        // identity out of every other authorization of this request and of the next request.
        // The container binds the contract, not the class, which is why it is resolved by the contract.
        /** @var Gate $gate */
        $gate = clone app(GateContract::class);

        return $gate->forUser($this->getAuthUser());
    }

    protected function composeCommentAction(Action $action, bool $reply): Action
    {
        return $action
            ->label(__($reply ? 'sn-comment::comment.reply_comment' : 'sn-comment::comment.add_comment'))
            ->modalHeading(__($reply ? 'sn-comment::comment.reply_comment_heading' : 'sn-comment::comment.add_comment_heading'))
            ->modalDescription(__('sn-comment::comment.comment_tip'))
            ->successNotificationTitle(__('sn-comment::comment.comment_success'))
            ->schema(fn (array $arguments): array => $this->editorSchema($this->findComment($arguments['id'] ?? null)))
            ->action(function (Action $action, array $data, array $arguments): void {
                $this->writeComment($action, $data, $arguments);
            })
            ->visible(function () use ($reply): bool {
                if ($this->commentable === null || ! $this->gate()->allows('create', [Utils::getCommentModel(), $this->commentable])) {
                    return false;
                }

                if (! $reply) {
                    return $this->canAddComment;
                }

                // Replies stay available in threads that do not allow new top-level comments, but only on a published comment.
                return $this->canReply
                    && property_exists($this, 'comment')
                    && $this->comment instanceof Comment
                    && $this->comment->status === CommentStatus::Normal;
            })
            ->stickyModalHeader()
            ->stickyModalFooter()
            ->modalWidth(fn (): Width => $this->isFormattedContent() ? Width::ThreeExtraLarge : Width::Large)
            ->closeModalByClickingAway(false);
    }

    protected function writeComment(Action $action, array $data, array $arguments): void
    {
        // A hidden button is not a guard: everything the visibility asks for is refused here again.
        $commenter = $this->getAuthUser();

        if ($commenter === null || $this->commentable === null) {
            // failure() only records the outcome of an action; halt() is what stops it.
            $action->failure();
            $action->halt();
        }

        $parent = $this->findComment($arguments['id'] ?? null);

        if ($parent !== null) {
            // Replies are only written on a published comment, and only when the component allows replies.
            if (! $this->canReply || $parent->status !== CommentStatus::Normal) {
                $action->failure();
                $action->halt();
            }
        } elseif (! $this->canAddComment) {
            $action->failure();
            $action->halt();
        }

        $this->gate()->authorize('create', [Utils::getCommentModel(), $this->commentable]);

        $service = app(CommentService::class);

        $content = (string) ($data['content'] ?? '');
        $attributes = ['status' => $this->commentStatus, 'images' => $data['images'] ?? []];

        $comment = $parent !== null
            ? $service->reply($parent, $commenter, $content, $this->getContentType(), $attributes)
            : $service->create($this->commentable, $commenter, $content, $this->getContentType(), $attributes);

        $this->dispatch(
            $parent !== null ? 'sn-comment-replied-' . ($comment->parent_id ?? 0) : 'sn-comment-created',
            commentId: $comment->getKey(),
        );
    }

    /** @return array<Component> */
    protected function editorSchema(?Comment $parentComment): array
    {
        $directory = SupportUtils::getFileDirectory('comment/comment_contents');

        return match ($this->getContentType()) {
            ContentType::Richtext => [
                $this->editorField(FormComponents::richEditor('content'), $parentComment)
                    ->fileAttachmentsDirectory($directory),
            ],
            ContentType::Markdown => [
                $this->editorField(
                    FormComponents::markdownEditor('content'),
                    $parentComment,
                    __('sn-comment::comment.comment_markdown_placeholder'),
                )->fileAttachmentsDirectory($directory),
            ],
            default => [
                $this->editorField(Forms\Components\Textarea::make('content'), $parentComment)
                    ->maxLength(Comment::CONTENT_MAX_LENGTH),
                FormComponents::plainImageUpload('images')
                    ->label(__('sn-comment::comment.comment_image'))
                    ->directory(SupportUtils::getFileDirectory('comment/comments'))
                    ->multiple()
                    ->maxFiles(9)
                    ->uploadingMessage(__('sn-comment::comment.comment_image_uploading')),
            ],
        };
    }

    /**
     * @param  Forms\Components\Textarea | Forms\Components\RichEditor | Forms\Components\MarkdownEditor  $field
     * @return Forms\Components\Textarea | Forms\Components\RichEditor | Forms\Components\MarkdownEditor
     */
    private function editorField($field, ?Comment $parentComment, ?string $placeholder = null)
    {
        return $field
            ->label(__('sn-comment::comment.comment_content'))
            ->placeholder($parentComment
                ? __('sn-comment::comment.reply_to') . ' @' . ($parentComment->commenter_name ?: __('sn-comment::comment.anonymized'))
                : ($placeholder ?? __('sn-comment::comment.comment_placeholder')))
            ->required();
    }
}
