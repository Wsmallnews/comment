<?php

use Wsmallnews\Comment\Enums\CommentStatus;
use Wsmallnews\Comment\Models;
use Wsmallnews\Support\Enums\ContentType;

return [
    /**
     * Content type of a new comment when nothing else says so.
     */
    'default_content_type' => ContentType::Textarea,

    /**
     * Status a new comment is published under when nothing else says so.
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
     * Whether physically deleting a commentable model also deletes its comments.
     * A site plugin may override it per model via
     * `cascade_delete.comment.{morphAlias}` in its frontend options.
     */
    'cascade_delete' => false,

    /**
     * Scheduled task that publishes comments left `unaudited`. A host that reviews comments
     * itself leaves it off and moves comments with CommentService::changeStatus().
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
         * How long a comment stays `unaudited` before the task publishes it. This is the
         * window a reviewer has; `0` publishes every `unaudited` comment on every run.
         */
        'delay_minutes' => 10,

        /**
         * Enable without overlapping tasks
         */
        'without_overlapping' => true,

        /**
         * Overlapping expire minutes (minutes)
         */
        'overlapping_expire_minutes' => 10,
    ],
];
