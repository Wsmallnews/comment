<?php

namespace Wsmallnews\Comment\Services;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Wsmallnews\Comment\Enums\CommentStatus;
use Wsmallnews\Comment\Exceptions\CommentException;
use Wsmallnews\Comment\Models\Comment;
use Wsmallnews\Comment\Models\Concerns\Commentable;
use Wsmallnews\Comment\Support\Utils;
use Wsmallnews\Support\Contracts\HasSnIdentifiable;
use Wsmallnews\Support\Enums\ContentType;
use Wsmallnews\Support\Features\Content\ContentSanitizer;

/**
 * The only write path of the comment domain, never tied to a Livewire component.
 * Callers own the transaction boundary; domain events dispatch after the outermost commit.
 * White-box write helper: callers own identity and business-rule authorization
 * (front-end components never go through the panel CommentPolicy).
 */
class CommentService
{
    /** Decides the status a new comment starts under; the host registers one at boot. */
    protected ?Closure $auditor = null;

    public function __construct(protected ContentSanitizer $sanitizer) {}

    /**
     * Register the auditor of new comments: it receives the unsaved comment and the proposed
     * status and returns the status to publish under (null keeps the proposal). Last registration wins.
     *
     * @param  null | Closure(Comment, CommentStatus): (CommentStatus | null)  $auditor
     */
    public function auditUsing(?Closure $auditor): static
    {
        $this->auditor = $auditor;

        return $this;
    }

    /**
     * Write a comment on a subject.
     *
     * @param  array{status?: CommentStatus, images?: array<int, string>, options?: array<string, mixed>}  $attributes
     */
    public function create(
        Model $commentable,
        Model $commenter,
        string $content,
        ContentType $contentType,
        array $attributes = [],
    ): Comment {
        $comment = $this->fill(new (Utils::getCommentModel()), $commentable, $commenter, $content, $contentType, $attributes);

        return $this->save($comment, $content, $contentType);
    }

    /**
     * Reply to a comment. The tree is two levels deep: the reply hangs under the
     * same root as the comment it answers.
     *
     * @param  array{status?: CommentStatus, images?: array<int, string>, options?: array<string, mixed>}  $attributes
     */
    public function reply(
        Comment $parent,
        Model $commenter,
        string $content,
        ContentType $contentType,
        array $attributes = [],
    ): Comment {
        if ($parent->trashed()) {
            throw new CommentException(__('sn-comment::comment.errors.reply_target_removed'));
        }

        $commentable = $parent->commentable;

        if ($commentable === null) {
            throw new CommentException(__('sn-comment::comment.errors.subject_removed'));
        }

        $comment = $this->fill(new (Utils::getCommentModel()), $commentable, $commenter, $content, $contentType, $attributes);

        $comment->forceFill([
            'parent_id' => $parent->parent_id ?: $parent->getKey(),
            'be_replyer_type' => $parent->commenter_type,
            'be_replyer_id' => $parent->commenter_id,
            'be_replyer_name' => $parent->commenter_name,
            'be_replyer_avatar_url' => $parent->commenter_avatar_url,
        ]);

        return $this->save($comment, $content, $contentType);
    }

    /** Move a comment to another status. */
    public function changeStatus(Comment $comment, CommentStatus $status): Comment
    {
        $comment->refresh();

        if ($comment->trashed()) {
            throw new CommentException(__('sn-comment::comment.errors.comment_removed'));
        }

        $comment->forceFill(['status' => $status])->save();

        return $comment;
    }

    /** Delete a comment together with its replies (soft while the model soft deletes). */
    public function delete(Comment $comment): void
    {
        if ($comment->trashed()) {
            return;
        }

        $comment->delete();
    }

    /** Restore a deleted comment and the replies that were deleted with it. */
    public function restore(Comment $comment): Comment
    {
        if ($comment->trashed()) {
            $comment->restore();
        }

        return $comment;
    }

    /** Physically delete every comment of a subject; only called when the subject is physically deleted. */
    public function deleteForCommentable(Model $commentable): void
    {
        $this->rootsOf($commentable)->withTrashed()->get()->each(function (Comment $comment): void {
            $comment->forceDelete();
        });
    }

    private function fill(
        Comment $comment,
        Model $commentable,
        Model $commenter,
        string $content,
        ContentType $contentType,
        array $attributes,
    ): Comment {
        if (! in_array(Commentable::class, class_uses_recursive($commentable))) {
            throw new CommentException('The commentable model must use the Commentable trait.');
        }

        if (! $commenter instanceof HasSnIdentifiable) {
            throw new CommentException('The commenter model must implement HasSnIdentifiable.');
        }

        $this->assertContent($content, $contentType);

        $status = $attributes['status'] ?? Utils::getDefaultCommentStatus();

        $comment->commentable()->associate($commentable);
        $comment->commenter()->associate($commenter);

        $comment->forceFill([
            'team_id' => $commentable->getAttribute('team_id'),
            'parent_id' => 0,
            'site' => $this->siteKeyOf($commentable),
            'partition' => $commentable->getPartition(),
            'content_type' => $contentType,
            'content' => $contentType === ContentType::Textarea ? $content : null,
            'images' => $attributes['images'] ?? [],
            'options' => $attributes['options'] ?? [],
            'commenter_name' => self::clip($commenter->getSnName(), 60),
            'commenter_avatar_url' => self::clip($commenter->getSnAvatarUrl(), 255),
            'status' => $status,
        ]);

        // The auditor reads the comment as it is about to be saved, so it is filled in first.
        $comment->status = $this->auditor?->__invoke($comment, $status) ?? $status;

        return $comment;
    }

    private function save(Comment $comment, string $content, ContentType $contentType): Comment
    {
        $comment->save();

        if ($contentType !== ContentType::Textarea) {
            $formatted = new (Utils::getCommentContentModel());

            $formatted->contentable()->associate($comment);

            // Rich text is stored as HTML, so it is cleaned before the first reader sees it.
            $formatted->forceFill([
                'team_id' => $comment->getTenantId(),
                'content' => $contentType === ContentType::Richtext ? $this->sanitizer->sanitize($content) : $content,
                'content_type' => $contentType,
            ])->save();
        }

        return $comment;
    }

    private function assertContent(string $content, ContentType $contentType): void
    {
        // Whitespace of any script counts as an empty comment, not only ASCII whitespace.
        if (preg_match('/^[\pZ\s]*$/u', $content) === 1) {
            throw new CommentException(__('sn-comment::comment.errors.empty_content'));
        }

        if ($contentType === ContentType::Textarea && mb_strlen($content) > Comment::CONTENT_MAX_LENGTH) {
            throw new CommentException(__('sn-comment::comment.errors.content_too_long', ['max' => Comment::CONTENT_MAX_LENGTH]));
        }
    }

    /** The data space of a comment is its subject's. */
    private function siteKeyOf(Model $commentable): string
    {
        $site = $commentable->getSiteKey();

        if (blank($site)) {
            throw new CommentException('A comment needs the data space of its subject.');
        }

        return (string) $site;
    }

    /** Top-level comments of a subject, named by its morph key so the lookup holds without a request context. */
    private function rootsOf(Model $commentable): Builder
    {
        return Utils::getCommentModel()::query()
            ->where('commentable_type', $commentable->getMorphClass())
            ->where('commentable_id', $commentable->getKey())
            ->where('parent_id', 0);
    }

    /** Truncate a display snapshot to the width of its column; null stays null. */
    private static function clip(string | HtmlString | null $value, int $limit): ?string
    {
        return $value === null ? null : Str::limit((string) $value, $limit, end: '');
    }
}
