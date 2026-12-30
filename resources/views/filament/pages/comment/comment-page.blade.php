@php
    $partition = static::getPartition();
    $contentType = static::getContentType();
    $commentStatus = static::getCommentStatus();
    $emptyLabel = static::getEmptyLabel();
    $emptyTipLabel = static::getEmptyTipLabel();
@endphp

<x-filament-panels::page>
    <livewire:sn-comment-fi-comment-components::comments
        :empty-label="$emptyLabel" :empty-tip-label="$emptyTipLabel"
        :partition="$partition"
        :permission-partition="$partition"
        :can-add-comment="false" :can-reply="false"
        :content-type="$contentType" :comment-status="$commentStatus"
        page-type="paginator"
        :load-children="false"
        :contained="true"
        :key="'fi-components-sn-comments:' . $partition"
    />
</x-filament-panels::page>