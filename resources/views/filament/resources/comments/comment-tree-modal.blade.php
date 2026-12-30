@if ($rootComment && $commentable)
    <livewire:sn-comment-fi-comment-components::comments
        :partition="$rootComment->partition"
        :permission-partition="$permissionPartition"
        :ids="[$rootComment->id]"
        :commentable="$commentable"
        :load-children="true"
        :content-type="$rootComment->content_type"
        :can-add-comment="false"
        page-type="paginator"
        :contained="false"
        :key="'comment-related-tree-' . $rootComment->id"
    />
@else
    <div class="sn-tip-text p-4">
        {{ __('sn-comment::comment.errors.comment_removed') }}
    </div>
@endif