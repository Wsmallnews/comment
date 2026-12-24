<?php

namespace Wsmallnews\Comment\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Wsmallnews\Comment\Enums\CommentStatus;
use Wsmallnews\Comment\Services\CommentService;
use Wsmallnews\Comment\Support\Utils;

/**
 * Publishes the comments that waited for a review longer than the configured delay.
 * It runs without a site or tenant, so it covers every data space: comments an
 * auditor or the panel moved away from `unaudited` are never touched.
 */
class AutoAuditCommentsCommand extends Command
{
    protected $signature = 'sn-comment:auto-audit';

    protected $description = 'Publish comments that waited for review longer than the configured delay';

    public function handle(): int
    {
        $delay = (int) Utils::getConfig('schedule_auto_audit.delay_minutes', 0);

        $comments = Utils::getCommentModel()::query()
            ->where('status', CommentStatus::Unaudited)
            ->when($delay > 0, fn ($query) => $query->where('created_at', '<=', now()->subMinutes($delay)))
            ->orderBy('id')
            ->lazyById(200);

        $published = 0;

        foreach ($comments as $comment) {
            DB::transaction(fn () => app(CommentService::class)->changeStatus($comment, CommentStatus::Normal));

            $published++;
        }

        $this->info("Published {$published} comments that waited more than {$delay} minutes.");

        return self::SUCCESS;
    }
}
