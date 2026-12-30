<x-filament-widgets::widget>
    @if ($commentable)
        <livewire:sn-comment-fi-comment-components::comments
            :empty-label="$emptyLabel" :empty-tip-label="$emptyTipLabel"
            :partition="$partition"
            :can-add-comment="$canAddComment" :can-reply="$canReply"
            :permission-partition="'main'"
            :commentable="$commentable"
            :content-type="$this->getContentType()" :comment-status="$commentStatus"
            page-name="comment-page"
            page-type="scroll"
            :load-children="false"
            :contained="$contained"
            :key="'fi-components-sn-comments:' . $record?->getKey()" />
    @endif
</x-filament-widgets::widget>