@php
    use Filament\Support\Icons\Heroicon;
@endphp

<div class="w-full @container">
    <div @class([
        'sn-container sn-padded' => $contained,
        'w-full flex flex-col sn-gap',
    ])>
        @if ($parentId === 0 && $this->commentAction->isVisible())
            <div class="w-full flex justify-end">
                {{ $this->commentAction }}
            </div>
        @endif

        @if ($comments->isNotEmpty())
            <x-sn-support::pagination :pagination="$pagination" class="flex flex-col sn-gap">
                @foreach($comments as $comment)
                    <livewire:sn-comment::components.comment
                        :commentable="$commentable" :comment="$comment" :auth-user="$authUser"
                        :initial-replies-count="$parentId === 0 ? ($comment->replies_count ?? 0) : 0"
                        :content-type="$this->getContentType()" :comment-status="$commentStatus"
                        :can-add-comment="$canAddComment" :can-reply="$canReply"
                        :load-children="$loadChildren"
                        :key="'components-sn-comment:' . $comment->id"
                    />
                @endforeach
            </x-sn-support::pagination>
        @else
            @if($parentId === 0)
                <x-sn-support::empty
                    :icon="Heroicon::OutlinedDocumentText"
                    icon-color="gray"
                    :heading="$this->getEmptyLabel()"
                    :description="$this->getEmptyTipLabel()"
                    :contained="false"
                />
            @endif
        @endif
    </div>

    <x-filament-actions::modals />
</div>