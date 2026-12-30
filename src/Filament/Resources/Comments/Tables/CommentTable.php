<?php

namespace Wsmallnews\Comment\Filament\Resources\Comments\Tables;

use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Wsmallnews\Comment\Enums\CommentStatus;
use Wsmallnews\Comment\Filament\Resources\Comments\BaseResource;
use Wsmallnews\Comment\Models\Comment;
use Wsmallnews\Comment\Services\CommentService;
use Wsmallnews\Comment\Support\Utils;
use Wsmallnews\Support\Filament\Actions\ActionComponents;
use Wsmallnews\Support\Filament\Filters\FilterComponents;
use Wsmallnews\Support\Filament\Tables\ColumnComponents;
use Wsmallnews\Support\Helpers\FilamentModelHelper;

class CommentTable
{
    /** @param  class-string<BaseResource>  $resourceClass */
    public static function configure(Table $table, string $resourceClass): Table
    {
        return $table
            ->columns([
                static::IDColumn(),
                static::contentColumn(),
                static::commentableColumn(),
                static::commenterColumn(),
                static::beReplyerColumn(),
                static::statusColumn(),
                static::createdAtColumn(),
                static::updateAtColumn(),
            ])
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with([
                'commentContent', 'commenter', 'commentable', 'beReplyer',
            ]))
            ->searchPlaceholder(__('sn-comment::comment.comment_resource.table.search_placeholder'))
            ->filtersFormWidth(Width::Medium)
            ->filters([
                static::commentableFilter($resourceClass),
                static::commenterFilter($resourceClass),
                static::beReplyerFilter($resourceClass),
                FilterComponents::statusFilter(CommentStatus::class),
                ...FilterComponents::createUpdateRangeFilter(),
            ])
            ->recordActions([
                ...ActionComponents::recordActions([
                    static::viewRelatedAction($resourceClass),
                    ViewAction::make(),
                    static::deleteAction(),
                ]),
            ])
            ->toolbarActions([
                ...ActionComponents::toolbarActions([
                    static::bulkStatusAction('approve', CommentStatus::Normal, Heroicon::OutlinedCheckCircle, 'success'),
                    static::bulkStatusAction('hide', CommentStatus::Hidden, Heroicon::OutlinedEyeSlash, 'gray'),
                    static::bulkStatusAction('reject', CommentStatus::Rejected, Heroicon::OutlinedShieldExclamation, 'danger'),
                    static::bulkDeleteAction(),
                ]),
            ]);
    }

    // ========================= Columns =========================

    protected static function IDColumn(): Tables\Columns\TextColumn
    {
        return Tables\Columns\TextColumn::make('id')
            ->label('ID')
            ->searchable()
            ->sortable()
            ->alignCenter()
            ->toggleable();
    }

    protected static function contentColumn(): Tables\Columns\TextColumn
    {
        return ColumnComponents::contentColumn(
            name: 'content',
            label: __('sn-comment::comment.comment_resource.table.content'),
            searchable: ['content'],
            actionResolver: function ($action) {
                $action
                    ->authorize('view')
                    ->modalContent(fn (Comment $record) => view('sn-support::filament.tables.columns.content-modal', [
                        'contentType' => $record->content_type,
                        'content' => $record->raw_content,
                    ]));

                return $action;
            }
        );
    }

    protected static function commenterColumn(): Tables\Columns\TextColumn
    {
        return ColumnComponents::morphColumn(
            'commenter_type',
            __('sn-comment::comment.comment_resource.table.commenter'),
            fn ($record) => $record->commenter,
            fn ($record) => $record->commenter_type,
            fn ($record) => $record->commenter_id,
        );
    }

    protected static function commentableColumn(): Tables\Columns\TextColumn
    {
        return ColumnComponents::morphColumn(
            'commentable_type',
            __('sn-comment::comment.comment_resource.table.commentable'),
            fn ($record) => $record->commentable,
            fn ($record) => $record->commentable_type,
            fn ($record) => $record->commentable_id,
        );
    }

    protected static function beReplyerColumn(): Tables\Columns\TextColumn
    {
        return ColumnComponents::morphColumn(
            'be_replyer_type',
            __('sn-comment::comment.comment_resource.table.be_replyer'),
            fn ($record) => $record->beReplyer,
            fn ($record) => $record->be_replyer_type,
            fn ($record) => $record->be_replyer_id,
        );
    }

    protected static function statusColumn(): Tables\Columns\TextColumn
    {
        return Tables\Columns\TextColumn::make('status')
            ->label(__('sn-comment::comment.comment_resource.table.status'))
            ->badge()
            ->toggleable();
    }

    protected static function createdAtColumn(): Tables\Columns\TextColumn
    {
        return Tables\Columns\TextColumn::make('created_at')
            ->label(__('sn-comment::comment.comment_resource.table.created_at'))
            ->sortable()
            ->toggleable();
    }

    protected static function updateAtColumn(): Tables\Columns\TextColumn
    {
        return Tables\Columns\TextColumn::make('updated_at')
            ->label(__('sn-comment::comment.comment_resource.table.updated_at'))
            ->sortable()
            ->toggleable();
    }

    // ========================= Filters =========================

    /** @param  class-string<BaseResource>  $resourceClass */
    protected static function commentableFilter(string $resourceClass): Tables\Filters\Filter
    {
        return FilterComponents::morphFilter(
            type: 'commentable',
            label: __('sn-comment::comment.comment_resource.filter.commentable'),
            options: fn (): array => FilamentModelHelper::getTypeOptions(static::typeOptions($resourceClass, 'commentable_type')),
            morphKeywordPlaceholder: __('sn-comment::comment.comment_resource.filter.commentable_keyword_placeholder')
        );
    }

    /** @param  class-string<BaseResource>  $resourceClass */
    protected static function commenterFilter(string $resourceClass): Tables\Filters\Filter
    {
        return FilterComponents::morphFilter(
            type: 'commenter',
            label: __('sn-comment::comment.comment_resource.filter.commenter'),
            options: fn (): array => FilamentModelHelper::getTypeOptions(static::typeOptions($resourceClass, 'commenter_type')),
            morphKeywordPlaceholder: __('sn-comment::comment.comment_resource.filter.commenter_keyword_placeholder')
        );
    }

    /** @param  class-string<BaseResource>  $resourceClass */
    protected static function beReplyerFilter(string $resourceClass): Tables\Filters\Filter
    {
        return FilterComponents::morphFilter(
            type: 'be_replyer',
            label: __('sn-comment::comment.comment_resource.filter.be_replyer'),
            options: fn (): array => FilamentModelHelper::getTypeOptions(static::typeOptions($resourceClass, 'be_replyer_type')),
            morphKeywordPlaceholder: __('sn-comment::comment.comment_resource.filter.be_replyer_keyword_placeholder')
        );
    }

    /**
     * 过滤项候选值只取本资源数据空间内的记录，不把别的站点 / 分区 / 租户的类型带进来。
     *
     * @param  class-string<BaseResource>  $resourceClass
     */
    protected static function typeOptions(string $resourceClass, string $column): Collection
    {
        return $resourceClass::getEloquentQuery()
            ->whereNotNull($column)
            ->distinct()
            ->pluck($column, $column);
    }

    // ========================= Actions =========================

    /** @param  class-string<BaseResource>  $resourceClass */
    protected static function viewRelatedAction(string $resourceClass): Action
    {
        return Action::make('viewRelated')
            ->authorize('view')
            ->label(__('sn-comment::comment.comment_resource.action.view_related'))
            ->icon(Heroicon::OutlinedBars3BottomLeft)
            ->color('gray')
            ->modal()
            ->modalWidth(Width::ThreeExtraLarge)
            ->modalSubmitAction(false)
            ->modalCancelAction(false)
            ->modalContent(function (Comment $record) use ($resourceClass) {
                // 上级评论同样只在本资源数据空间内取
                $rootComment = $record->parent_id
                    ? $resourceClass::getEloquentQuery()->find($record->parent_id)
                    : $record;

                return view('sn-comment::filament.resources.comments.comment-tree-modal', [
                    'rootComment' => $rootComment,
                    'commentable' => $record->commentable,
                    'permissionPartition' => $resourceClass::getPartition(),
                ]);
            });
    }

    protected static function deleteAction(): DeleteAction
    {
        return DeleteAction::make()
            ->modalDescription(__('sn-comment::comment.comment_resource.action.delete_description'))
            ->using(function (Comment $record): bool {
                app(CommentService::class)->delete($record);

                return true;
            });
    }

    // ========================= Bulk Actions =========================

    /** The three audit bulk actions differ only in the status they move the comments to. */
    private static function bulkStatusAction(string $key, CommentStatus $status, Heroicon $icon, string $color): BulkAction
    {
        $label = "sn-comment::comment.comment_resource.action.bulk_{$key}";

        return ActionComponents::bulkAction(
            name: "bulk_{$key}",
            process: function (BulkAction $action, Comment $record) use ($status): void {
                if ($record->status === $status) {
                    $action->reportBulkProcessingFailure();

                    return;
                }

                app(CommentService::class)->changeStatus($record, $status);
            },
        )
            ->label(__($label))
            ->icon($icon)
            ->color($color)
            ->modalHeading(__("{$label}_heading"))
            ->modalDescription(__("{$label}_description"))
            ->authorize('audit', Utils::getCommentModel());
    }

    protected static function bulkDeleteAction(): BulkAction
    {
        return DeleteBulkAction::make()
            ->modalDescription(__('sn-comment::comment.comment_resource.action.bulk_delete_description'))
            ->using(function (DeleteBulkAction $action, Collection $records): void {
                ActionComponents::safeBulkProcess(
                    action: $action,
                    records: $records,
                    process: function (BulkAction $action, Comment $record): void {
                        // 已被级联删除的子评论静默跳过，不计入失败
                        if ($record->trashed()) {
                            return;
                        }

                        app(CommentService::class)->delete($record);
                    },
                );
            });
    }
}
