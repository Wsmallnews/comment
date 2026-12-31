<?php

namespace Wsmallnews\Comment\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Wsmallnews\Comment\Enums\CommentStatus;
use Wsmallnews\Comment\Support\Utils;
use Wsmallnews\Media\Casts\MediaCollectionCast;
use Wsmallnews\Preference\Models\Concerns\HasPreferences;
use Wsmallnews\Support\Casts\CounterCast;
use Wsmallnews\Support\Contracts\HasSnSubject;
use Wsmallnews\Support\Enums\ContentType;
use Wsmallnews\Support\Models\Concerns\HasActivityLog;
use Wsmallnews\Support\Models\SupportModel;
use Wsmallnews\Support\Support\Utils as SupportUtils;

class Comment extends SupportModel implements HasSnSubject
{
    use HasActivityLog;
    use HasPreferences;
    use SoftDeletes;

    /** Width of the `content` column; CommentService refuses longer plain text. */
    public const CONTENT_MAX_LENGTH = 2048;

    /** `options` flag: the reply went because its root comment was deleted. */
    public const REPLY_REMOVED_WITH_ROOT = 'reply_removed_with_root';

    protected $table = 'sn_comments';

    protected $casts = [
        'counter' => CounterCast::class,
        'images' => MediaCollectionCast::class,
        'options' => 'array',
        'status' => CommentStatus::class,
        'content_type' => ContentType::class,
    ];

    protected static array $recordEvents = ['deleted'];

    protected function getActivityTitleAttribute(): string
    {
        return 'id';
    }

    protected function getActivityIgnoreAttributes(): array
    {
        return ['updated_at'];
    }

    public function getSnSubjectId(): int
    {
        return $this->id;
    }

    public function getSnSubjectTitle(): string | HtmlString | null
    {
        return $this->content ? Str::limit($this->content, 50) : $this->content_type->getLabel();
    }

    public function getSnSubjectDescription(): string | HtmlString | null
    {
        return $this->commenter_name;
    }

    public function getSnSubjectCoverUrl(): string | HtmlString | null
    {
        return media_url($this->commenter_avatar_url);
    }

    /** Raw stored content for this comment's own content type: formatted rows live in commentContent. */
    protected function rawContent(): Attribute
    {
        return Attribute::get(fn (): string => in_array($this->content_type, [ContentType::Richtext, ContentType::Markdown], true)
            ? (string) ($this->commentContent?->content ?? '')
            : (string) ($this->content ?? ''));
    }

    public function scopeNormal($query)
    {
        return $query->where('status', CommentStatus::Normal);
    }

    public function scopeUnaudited($query)
    {
        return $query->where('status', CommentStatus::Unaudited);
    }

    public function scopeHidden($query)
    {
        return $query->where('status', CommentStatus::Hidden);
    }

    public function scopeRejected($query)
    {
        return $query->where('status', CommentStatus::Rejected);
    }

    /**
     * What a viewer may see: every normal comment plus the viewer's own comments still
     * waiting for review or rejected by a moderator. Comments hidden by moderators stay out.
     */
    public function scopeVisibleTo($query, ?Model $viewer = null)
    {
        return $query->where(function (Builder $query) use ($viewer): void {
            $query->normal();

            if ($viewer !== null) {
                $query->orWhere(function (Builder $query) use ($viewer): void {
                    $query->where('commenter_type', $viewer->getMorphClass())
                        ->where('commenter_id', $viewer->getKey())
                        ->whereIn('status', [CommentStatus::Unaudited, CommentStatus::Rejected]);
                });
            }
        });
    }

    /**
     * Aggregate the reply count onto each row as `replies_count`; with no viewer every status is
     * counted, with a viewer only the replies that viewer may see. Used on top-level lists so the
     * per-comment expand count does not run one query per row.
     */
    public function scopeWithRepliesCount($query, ?Model $viewer = null, bool $visibleToViewer = true)
    {
        return $query->withCount(['replies as replies_count' => function (Builder $query) use ($viewer, $visibleToViewer): void {
            if ($visibleToViewer) {
                $query->visibleTo($viewer);
            }
        }]);
    }

    public function commentable(): MorphTo
    {
        return $this->morphTo();
    }

    public function commenter(): MorphTo
    {
        return $this->morphTo();
    }

    public function beReplyer(): MorphTo
    {
        return $this->morphTo();
    }

    /** Replies of this comment, unordered; used for counting, filtering and cascades. */
    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function commentContent(): MorphOne
    {
        return $this->morphOne(Utils::getCommentContentModel(), 'contentable');
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(SupportUtils::getTenantModel());
    }
}
