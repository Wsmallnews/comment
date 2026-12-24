<?php

namespace Wsmallnews\Comment\Facades;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Facade;
use Wsmallnews\Comment\Enums\CommentStatus;
use Wsmallnews\Comment\Services\CommentService;
use Wsmallnews\Support\Enums\ContentType;

/**
 * @method static CommentService auditUsing(?\Closure $auditor)
 * @method static \Wsmallnews\Comment\Models\Comment create(Model $commentable, Model $commenter, string $content, ContentType $contentType, array $attributes = [])
 * @method static \Wsmallnews\Comment\Models\Comment reply(\Wsmallnews\Comment\Models\Comment $parent, Model $commenter, string $content, ContentType $contentType, array $attributes = [])
 * @method static \Wsmallnews\Comment\Models\Comment changeStatus(\Wsmallnews\Comment\Models\Comment $comment, CommentStatus $status)
 * @method static void delete(\Wsmallnews\Comment\Models\Comment $comment)
 * @method static \Wsmallnews\Comment\Models\Comment restore(\Wsmallnews\Comment\Models\Comment $comment)
 * @method static void deleteForCommentable(Model $commentable)
 *
 * @see CommentService
 */
class Comment extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return CommentService::class;
    }
}
