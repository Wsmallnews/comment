<?php

namespace Wsmallnews\Comment\Filament\Pages\Comment;

use Wsmallnews\Comment\Enums\CommentStatus;
use Wsmallnews\Comment\Support\Utils;
use Wsmallnews\Support\Enums\ContentType;
use Wsmallnews\Support\Filament\Concerns\CanBeConfigured;

final class CommentPage extends Base
{
    use CanBeConfigured;

    public static function getContentType(): ContentType
    {
        return self::resolveCustomProperty('contentType') ?? Utils::getDefaultContentType();
    }

    public static function getCommentStatus(): CommentStatus
    {
        return self::resolveCustomProperty('commentStatus') ?? Utils::getDefaultCommentStatus();
    }

    public static function getEmptyLabel(): ?string
    {
        return self::resolveCustomProperty('emptyLabel') ?? parent::getEmptyLabel();
    }

    public static function getEmptyTipLabel(): ?string
    {
        return self::resolveCustomProperty('emptyTipLabel') ?? parent::getEmptyTipLabel();
    }
}
