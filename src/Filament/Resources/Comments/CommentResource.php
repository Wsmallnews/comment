<?php

namespace Wsmallnews\Comment\Filament\Resources\Comments;

use Wsmallnews\Comment\Filament\Resources\Comments\Pages\ListComments;
use Wsmallnews\Comment\Filament\Resources\Comments\Pages\ViewComment;
use Wsmallnews\Support\Filament\Concerns\CanBeConfigured;

final class CommentResource extends BaseResource
{
    use CanBeConfigured;

    public static function getPages(): array
    {
        return [
            'index' => ListComments::route('/'),
            'view' => ViewComment::route('/{record}'),
        ];
    }
}
