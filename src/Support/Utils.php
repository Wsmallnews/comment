<?php

declare(strict_types=1);

namespace Wsmallnews\Comment\Support;

use Wsmallnews\Comment\Enums\CommentStatus;
use Wsmallnews\Comment\Exceptions\CommentException;
use Wsmallnews\Support\Data\ScopeableContext;
use Wsmallnews\Support\Enums\ContentType;
use Wsmallnews\Support\Features\Site\SiteContext;

/**
 * Utility class for Comment package configuration and helpers.
 */
class Utils
{
    /**
     * Get configuration value.
     *
     * @param  string|null  $name  Configuration key (dot notation)
     * @param  mixed  $default  Default value if not found
     */
    public static function getConfig(?string $name = null, mixed $default = null): mixed
    {
        $config = config('sn-comment');

        return $name ? (data_get($config, $name) ?? $default) : $config;
    }

    /**
     * Get default contentType.
     */
    public static function getDefaultContentType(): ContentType
    {
        return self::getConfig('default_content_type') ?? ContentType::Textarea;
    }

    /**
     * Get default comment status.
     */
    public static function getDefaultCommentStatus(): CommentStatus
    {
        return self::getConfig('default_status') ?? CommentStatus::Normal;
    }

    /**
     * Get model class by name.
     *
     * @param  string  $name  Model name (e.g., 'post', 'navigation')
     * @param  bool  $shouldException  Whether to throw exception if not found
     *
     * @throws CommentException
     */
    public static function getModel(string $name, bool $shouldException = true): ?string
    {
        $model = self::getConfig('models')[$name] ?? null;

        if (blank($model) && $shouldException) {
            throw new CommentException("Model {$name} not found.");
        }

        return $model;
    }

    /**
     * Get Comment model class.
     *
     * @return string Models\Comment
     */
    public static function getCommentModel(): string
    {
        return self::getModel('comment');
    }

    /**
     * Get Comment Content model class.
     *
     * @return string Models\CommentContent
     */
    public static function getCommentContentModel(): string
    {
        return self::getModel('comment_content');
    }

    /**
     * Get file directory path with optional type and date.
     *
     * @param  string|null  $type  Directory type
     */
    public static function getFileDirectory(?string $type = null): string
    {
        return self::getConfig('file_directory', 'sn/comment/') . ($type ? $type . '/' : '') . date('Ymd');
    }
}
