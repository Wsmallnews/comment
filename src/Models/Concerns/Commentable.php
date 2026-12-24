<?php

namespace Wsmallnews\Comment\Models\Concerns;

use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Wsmallnews\Comment\Services\CommentService;
use Wsmallnews\Comment\Support\Utils;
use Wsmallnews\Support\Features\Site\SiteContext;

/** Makes a model the subject of comments. */
trait Commentable
{
    public function comments(): MorphMany
    {
        // The subject anchors its own records: only the tenant rule applies, never site or partition.
        return $this->morphMany(Utils::getCommentModel(), 'commentable')->tenant();
    }

    protected static function bootCommentable(): void
    {
        static::deleted(function (self $subject): void {
            $softDeletes = in_array(SoftDeletes::class, class_uses_recursive($subject), true);

            // Soft-deleting a subject leaves its comments untouched; only physical deletion cascades.
            if ($softDeletes && ! $subject->isForceDeleting()) {
                return;
            }

            $enabled = app(SiteContext::class)->preferredFrontend()?->getOption(
                'cascade_delete.comment.' . $subject->getMorphClass(),
                (bool) Utils::getConfig('cascade_delete', false)
            ) ?? (bool) Utils::getConfig('cascade_delete', false);

            if (! $enabled) {
                return;
            }

            $write = fn () => app(CommentService::class)->deleteForCommentable($subject);

            DB::transactionLevel() > 0 ? $write() : DB::transaction($write);
        });
    }
}
