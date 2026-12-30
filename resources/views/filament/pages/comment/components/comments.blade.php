@php
    use Filament\Support\Icons\Heroicon;
@endphp

<div class="w-full">
    <div @class([
        'sn-container sn-padded' => $contained,
        'w-full flex flex-col sn-gap',
    ])>
        @if ($parentId === 0 && $this->filamentCommentAction->isVisible())
            <div class="w-full flex justify-end">
                {{ $this->filamentCommentAction }}
            </div>
        @endif

        @if ($comments->isNotEmpty())
            <x-sn-support::pagination :pagination="$pagination" class="flex flex-col sn-gap">
                @foreach($comments as $comment)
                    <livewire:sn-comment-fi-comment-components::comment
                        :commentable="$commentable" :comment="$comment" :auth-user="$authUser"
                        :initial-replies-count="$parentId === 0 ? ($comment->replies_count ?? 0) : 0"
                        :content-type="$this->getContentType()" :comment-status="$commentStatus"
                        :permission-partition="$permissionPartition"
                        :can-add-comment="$canAddComment" :can-reply="$canReply"
                        :load-children="$loadChildren"
                        :key="'fi-components-sn-comment:' . $comment->id"
                    />
                @endforeach
            </x-sn-support::pagination>
        @else
            @if($parentId === 0)
                <x-filament::empty-state
                    :contained="false"
                    :icon="Heroicon::OutlinedDocumentText"
                    icon-color="gray"
                >
                    <x-slot name="heading">
                        {{ $this->getEmptyLabel() }}
                    </x-slot>

                    <x-slot name="description">
                        {{ $this->getEmptyTipLabel() }}
                    </x-slot>
                </x-filament::empty-state>
            @endif
        @endif
    </div>

    <x-filament-actions::modals />
</div>