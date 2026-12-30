<?php

namespace Wsmallnews\Comment\Filament;

use Wsmallnews\Comment\Filament\Pages\Comment\CommentPage;
use Wsmallnews\Comment\Filament\Resources\Comments\CommentResource;
use Wsmallnews\Support\Filament\Resources\ResourceBundle;

/**
 * Panel components of the comment package, registered as one unit by a site-owning plugin.
 */
final class CommentBundle extends ResourceBundle
{
    public static function make(): static
    {
        return parent::make()
            ->resources([
                CommentResource::class,
            ])
            ->pages([
                CommentPage::class,
            ]);
    }
}
