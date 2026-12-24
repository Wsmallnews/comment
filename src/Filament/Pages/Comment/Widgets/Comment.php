<?php

namespace Wsmallnews\Comment\Filament\Pages\Comment\Widgets;

use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Reactive;
use Wsmallnews\Comment\Livewire\Concerns\CanAddComment;
use Wsmallnews\Comment\Livewire\Concerns\HasCommentStatus;
use Wsmallnews\Comment\Support\Utils;
use Wsmallnews\Support\Enums\ContentType;
use Wsmallnews\Support\Filament\Widgets\Base;
use Wsmallnews\Support\Livewire\Concerns\CanBeContained;
use Wsmallnews\Support\Livewire\Concerns\HasContentType;

/** The comment list of one record, embedded in the view page of a Filament resource. */
class Comment extends Base
{
    use CanAddComment;
    use CanBeContained;
    use HasCommentStatus;
    use HasContentType;

    #[Reactive]
    public ?Model $record = null;

    /** Heading of the empty state; null shows the translation. */
    #[Locked]
    public ?string $emptyLabel = null;

    /** Second line of the empty state; null shows the translation. */
    #[Locked]
    public ?string $emptyTipLabel = null;

    protected int | string | array $columnSpan = 'full';

    protected string $view = 'sn-comment::filament.pages.comment.widgets.comment';

    public static function canView(): bool
    {
        return Filament::auth()->user()?->can('viewAny', Utils::getCommentModel()) ?? false;
    }

    public function getViewData(): array
    {
        return [
            'commentable' => $this->record,
            'partition' => $this->partition,
        ];
    }

    /** The editor follows the comment package default unless the widget sets a type. */
    protected function defaultContentType(): ContentType
    {
        return Utils::getDefaultContentType();
    }
}
