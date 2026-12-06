<?php

use Wsmallnews\Comment\Enums\CommentStatus;
use Wsmallnews\Comment\Models;
use Wsmallnews\Support\Enums\ContentType;

return [
    /**
     * Default comment contentType
     */
    'default_content_type' => ContentType::Textarea,

    /**
     * Default comment status
     */
    'default_status' => CommentStatus::Normal,

    /**
     * Custom models
     */
    'models' => [
        'comment' => Models\Comment::class,
        'comment_content' => Models\CommentContent::class,
    ],

    /**
     * 本包无站点：组件由 panel 或站点包引入，scope 默认 [pluginId, 0]（即 sn-comment），
     * 子 scope 用 'scope_suffix' 覆盖。
     *
     * 资源清单（默认注释，解开即注册；内存注入 resources([...])/pages([...]) 对同类覆盖）。
     */

    /**
     * Whether to automatically register the scheduled task for auto-auditing comments.
     */
    'schedule_auto_audit' => [
        /**
         * Whether to automatically register the scheduled task for auto-auditing comments.
         */
        'enabled' => false,

        /**
         * Auto-audit comments frequency
         * Support all Laravel schedule frequency methods, like:
         * 'everyMinute', 'everyFiveMinutes', 'everyTenMinutes',
         * 'everyThirtyMinutes', 'hourly', 'daily', 'weekly'
         *
         * Parameter format:
         * dailyAt:13:00 => dailyAt('13:00') | monthlyOn:4,15:00 => monthlyOn(4, '15:00')
         */
        'frequency' => 'everyFiveMinutes',

        /**
         * Enable without overlapping tasks
         */
        'without_overlapping' => true,

        /**
         * Overlapping expire minutes (minutes)
         */
        'overlapping_expire_minutes' => 10,
    ],

    /**
     * File base directory (only used by filament default upload component (Forms\Components\FileUpload))
     */
    'file_directory' => 'sn/comment/',
];
