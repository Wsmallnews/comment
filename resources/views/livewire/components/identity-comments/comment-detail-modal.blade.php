@php
    use Wsmallnews\Support\Helpers\FilamentModelHelper;
@endphp

@if ($root && $root->commentable)
    @php
        $commentable = $root->commentable;
        $subjectLabel = FilamentModelHelper::getModelLabel($commentable);
        $subjectTitle = FilamentModelHelper::getTitle($commentable);
    @endphp

    <div class="w-full flex flex-col gap-4">
        <div class="flex items-center gap-1.5 min-w-0">
            <span class="sn-badge sn-badge-primary">{{ $subjectLabel }}</span>
            <span class="sn-tip-text truncate">{{ $subjectTitle }}</span>
        </div>

        {{-- 主体锚定的评论树：只回复，不提供“添加评论”入口 --}}
        <livewire:sn-comment::components.comments
            :commentable="$commentable"
            :ids="[$root->id]"
            :load-children="true"
            :content-type="$root->content_type"
            :can-add-comment="false"
            :can-reply="true"
            :auth-user="$authUser"
            page-type="paginator"
            :contained="false"
            :key="'sn-comment-detail-tree-' . $root->id"
        />

        <div class="sn-tip-text border-t border-gray-100 dark:border-gray-800 pt-3">
            {{ __('sn-comment::comment.flat_list.detail_tip') }}
        </div>
    </div>
@elseif ($comment)
    <div class="w-full flex flex-col gap-4">
        <div class="sn-tip-text">{{ __('sn-comment::comment.flat_list.subject_removed') }}</div>

        {{-- 主体被删除：退化为只读的当前单条 --}}
        @include('sn-comment::livewire.components.identity-comments.comment-row', [
            'comment' => $comment,
            'showActions' => false,
            'showSubject' => false,
            'wireKey' => 'detail-' . $comment->id,
        ])
    </div>
@else
    <div class="sn-tip-text">{{ __('sn-comment::comment.errors.comment_removed') }}</div>
@endif