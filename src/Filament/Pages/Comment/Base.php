<?php

namespace Wsmallnews\Comment\Filament\Pages\Comment;

use BackedEnum;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use UnitEnum;
use Wsmallnews\Comment\Enums\CommentStatus;
use Wsmallnews\Comment\Support\Utils;
use Wsmallnews\Support\Enums\ContentType;
use Wsmallnews\Support\Filament\Concerns\RequiresConfiguration;
use Wsmallnews\Support\Filament\Pages\PageConfiguration;

abstract class Base extends Page
{
    use RequiresConfiguration;

    protected static ?string $configurationClass = PageConfiguration::class;

    protected static ?string $pluralModelLabel = null;

    protected static string | BackedEnum | null $navigationIcon = Heroicon::OutlinedChatBubbleLeft;

    protected static string | BackedEnum | null $activeNavigationIcon = Heroicon::ChatBubbleLeft;

    protected static ?string $slug = 'page-comments';

    protected static ?int $navigationSort = 1;

    protected static ?string $emptyLabel = null;

    protected static ?string $emptyTipLabel = null;

    protected static ContentType $contentType = ContentType::Textarea;

    protected static CommentStatus $commentStatus = CommentStatus::Normal;

    protected string $view = 'sn-comment::filament.pages.comment.comment-page';

    /** The comment tree page shares the resource's `view_any_comment` permission. */
    public static function canAccess(): bool
    {
        return Filament::auth()->user()?->can('viewAny', Utils::getCommentModel()) ?? false;
    }

    public static function getModelLabel(): string
    {
        return static::$modelLabel ?? __('sn-comment::comment.comment_page.model_label');
    }

    public static function getPluralModelLabel(): string
    {
        return static::$pluralModelLabel ?? __('sn-comment::comment.comment_page.plural_model_label');
    }

    public function getTitle(): string | Htmlable
    {
        return static::$title ?? __('sn-comment::comment.comment_page.title');
    }

    public static function getNavigationLabel(): string
    {
        return static::$navigationLabel ?? static::$title ?? __('sn-comment::comment.comment_page.navigation_label');
    }

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        return static::$navigationGroup ?? __('sn-comment::comment.global_default.navigation_group');
    }

    public static function getContentType(): ContentType
    {
        return static::$contentType ?? ContentType::Textarea;
    }

    public static function getCommentStatus(): CommentStatus
    {
        return static::$commentStatus ?? CommentStatus::Normal;
    }

    public static function getEmptyLabel(): ?string
    {
        return static::$emptyLabel ?? __('sn-comment::comment.comment_page.no_comments');
    }

    public static function getEmptyTipLabel(): ?string
    {
        return static::$emptyTipLabel ?? __('sn-comment::comment.comment_page.no_comments_description');
    }
}
