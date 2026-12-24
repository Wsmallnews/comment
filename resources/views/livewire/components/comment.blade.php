@php
    use Filament\Support\Icons\Heroicon;
    use Illuminate\Support\Arr;
    use Wsmallnews\Comment\Enums\CommentStatus;

    $childPageName = 'ccp_' . $comment->id . '_children';
    $visibleRepliesCount = $this->visibleRepliesCount();
@endphp

<div class="w-full @container">
    <div class="w-full flex gap-2.5 @md:gap-4 grow">
        <div class="w-8 h-8 @md:w-10 @md:h-10 shrink-0 rounded-full overflow-hidden bg-gray-100 dark:bg-gray-800">
            @if ($comment->commenter_avatar_url)
                <x-filament::avatar
                    :src="files_url($comment->commenter_avatar_url)"
                    :alt="$comment->commenter_name ?: __('sn-comment::comment.anonymized')"
                    size="lg"
                />
            @else
                <div class="sn-image-placeholder sn-motion-scale">
                    <x-filament::icon :icon="Heroicon::OutlinedUser" class="w-full h-full" aria-hidden="true" />
                </div>
            @endif
        </div>

        <div class="flex flex-col gap-2.5 @md:gap-4 grow overflow-hidden">
            <div class="w-full flex flex-col gap-2 grow">
                <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5">
                    <div class="sn-tip-text inline-block">{{ $comment->commenter_name ?: __('sn-comment::comment.anonymized') }}</div>

                    @if ($comment->be_replyer_id)
                        <x-filament::icon :icon="Heroicon::OutlinedPlay" class="sn-tip-text w-3 h-3" />
                        <div class="sn-tip-text inline-block">{{ $comment->be_replyer_name ?: __('sn-comment::comment.anonymized') }}</div>
                    @endif

                    @if ($comment->status !== CommentStatus::Normal)
                        @php
                            $badge = sn_badge_color($comment->status->getColor());
                        @endphp
                        <span class="sn-badge {{ $badge['class'] }}" style="{{ $badge['style'] }}">
                            <x-filament::icon :icon="$comment->status->getIcon()" class="w-3 h-3" aria-hidden="true" />
                            {{ $comment->status->getLabel() }}
                        </span>
                    @endif
                </div>

                <div class="w-full flex flex-col gap-2">
                    {{-- The support component knows how to read/sanitize each content type --}}
                    <x-sn-support::collapse-content
                        :content-type="$comment->content_type"
                        :content="$comment->raw_content"
                    />

                    @if ($comment->images)
                        @php
                            $galleries = Arr::map($comment->images, function ($gallery) {
                                return files_url($gallery);
                            });
                        @endphp
                        <x-sn-support::lightbox class="w-full" :galleries="$galleries" thumb-class="size-20" />
                    @endif
                </div>

                <div class="sn-tip-text flex flex-wrap justify-between items-center gap-x-2 gap-y-1">
                    <div class="flex gap-2">
                        <div title="{{ $comment->created_at }}">{{ $comment->created_at->diffForHumans() }}</div>

                        @if ($this->replyAction->isVisible())
                            <span class="sn-tip-text sn-hover flex items-center cursor-pointer" wire:click="mountAction('reply', { id: {{ $comment->id }} })">
                                <x-filament::loading-indicator class="h-4 w-4 mr-2 inline-block" wire:loading wire:target="mountAction('reply', { id: {{ $comment->id }} })"/>
                                {{ __('sn-comment::comment.reply') }}
                            </span>
                        @endif
                    </div>
                    <div class="sn-tip-text flex items-center gap-1">
                        <x-filament::loading-indicator class="size-4" wire:loading wire:target="toggleLike" />
                        {{-- Liked state is told by colour: only outlined icon constants are allowed --}}
                        <x-filament::icon :icon="Heroicon::OutlinedHeart" :class="'size-4 cursor-pointer' . ($comment->has_liked ? ' text-red-500' : '')" wire:click="toggleLike" wire:loading.remove wire:target="toggleLike" />
                        <span>{{ $comment->counter['like_num'] ?? 0 }}</span>
                    </div>
                </div>
            </div>

            {{-- 子评论列表 --}}
            @if ($visibleRepliesCount > 0)
                @if (!$loadChildren)
                    <div class="sn-tip-text w-full flex items-center gap-2 relative">
                        <div class="w-8 inline-block">
                            <div class="h-0.25 w-8 border-b border-gray-400 absolute top-1/2"></div>
                        </div>
                        <div class="flex justify-center items-center gap-2" wire:loading.flex wire:target="startLoadChildren">
                            <x-filament::loading-indicator class="size-4 inline-block" />{{ __('sn-comment::comment.loading_more') }}
                        </div>
                        <div class="inline-block cursor-pointer" wire:loading.remove wire:target="startLoadChildren" wire:click="startLoadChildren">{{ __('sn-comment::comment.expand_replies', ['count' => $visibleRepliesCount]) }}</div>
                    </div>
                @else
                    <div class="w-full" @hidden="$wire.hiddenChildren">
                        <livewire:sn-comment::components.comments
                            :parent-id="$comment->id"
                            :commentable="$commentable" :auth-user="$authUser"
                            :content-type="$this->getContentType()" :comment-status="$commentStatus"
                            :can-add-comment="$canAddComment" :can-reply="$canReply"
                            :page-name="$childPageName"
                            page-type="manual"
                            :load-children="false"
                            :contained="false"
                            :key="'components-sn-comment-children:' . $comment->id"
                        />
                    </div>
                @endif
            @endif
        </div>
    </div>

    <x-filament-actions::modals />
</div>