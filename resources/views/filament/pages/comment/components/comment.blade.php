@php
    use Filament\Support\Icons\Heroicon;
    use Illuminate\Support\Arr;

    $childPageName = 'fccp_' . $comment->id . '_children';
    $repliesCount = $this->repliesCount();
@endphp

<div class="w-full">
    <div class="w-full flex sn-gap grow">
        <div class="w-10 h-10 shrink-0 rounded-full overflow-hidden bg-gray-100 dark:bg-gray-800">
            @if ($comment->commenter_avatar_url)
                <x-filament::avatar
                    :src="files_url($comment->commenter_avatar_url)"
                    :alt="$comment->commenter_name ?: __('sn-comment::comment.anonymized')"
                    size="lg"
                />
            @else
                <div class="sn-image-placeholder sn-motion-scale">
                    <x-filament::icon :icon="Heroicon::OutlinedUser" class="w-10 h-10" aria-hidden="true" />
                </div>
            @endif
        </div>

        <div class="flex flex-col gap-4 grow">
            <div class="w-full flex flex-col gap-2 grow">
                <div class="flex items-center gap-2 justify-between">
                    <div class="flex items-center gap-2">
                        <div class="sn-tip-text inline-block">{{ $comment->commenter_name ?: __('sn-comment::comment.anonymized') }}</div>

                        @if ($comment->be_replyer_id)
                            <x-filament::icon :icon="Heroicon::OutlinedPlay" class="sn-tip-text w-3 h-3" />
                            <div class="sn-tip-text inline-block">{{ $comment->be_replyer_name ?: __('sn-comment::comment.anonymized') }}</div>
                        @endif
                    </div>

                    <div class="flex items-center gap-2">
                        @if ($this->filamentDeleteAction->isVisible())
                            <span class="sn-tip-text sn-danger-text flex items-center cursor-pointer" wire:click="mountAction('filamentDelete', { key: {{ $comment->getKey() }} })">
                                <x-filament::loading-indicator class="h-4 w-4 mr-2 inline-block" wire:loading wire:target="mountAction('filamentDelete', { key: {{ $comment->getKey() }} })"/>
                                {{ __('filament-actions::delete.single.label') }}
                            </span>
                        @endif
                        @if ($this->filamentStatusAction->isVisible())
                            <span class="sn-tip-text sn-info-text flex items-center cursor-pointer" wire:click="mountAction('filamentStatus', { key: {{ $comment->getKey() }} })">
                                <x-filament::loading-indicator class="h-4 w-4 mr-2 inline-block" wire:loading wire:target="mountAction('filamentStatus', { key: {{ $comment->getKey() }} })"/>
                                {{ __('sn-comment::comment.action.audit_status_action') }}
                            </span>
                        @endif
                    </div>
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

                <div class="sn-tip-text flex justify-between items-center">
                    <div class="flex gap-2">
                        <div title="{{ $comment->created_at }}">{{ $comment->created_at->diffForHumans() }}</div>

                        @if ($this->filamentReplyAction->isVisible())
                            <span class="sn-tip-text sn-hover flex items-center cursor-pointer" wire:click="mountAction('filamentReply', { id: {{ $comment->id }} })">
                                <x-filament::loading-indicator class="h-4 w-4 mr-2 inline-block" wire:loading wire:target="mountAction('filamentReply', { id: {{ $comment->id }} })"/>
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
            @if ($repliesCount > 0)
                @if (!$loadChildren)
                    <div class="sn-tip-text w-full flex items-center gap-2 relative">
                        <div class="w-8 inline-block">
                            <div class="h-0.25 w-8 border-b border-gray-400 absolute top-1/2"></div>
                        </div>
                        <div class="flex justify-center items-center gap-2" wire:loading.flex wire:target="startLoadChildren">
                            <x-filament::loading-indicator class="size-4 inline-block" />{{ __('sn-comment::comment.loading_more') }}
                        </div>
                        <div class="inline-block cursor-pointer" wire:loading.remove wire:target="startLoadChildren" wire:click="startLoadChildren">
                            {{ __('sn-comment::comment.expand_replies', ['count' => $repliesCount]) }}
                        </div>
                    </div>
                @else
                    <div class="w-full" @hidden="$wire.hiddenChildren">
                        <livewire:sn-comment-fi-comment-components::comments
                            :parent-id="$comment->id"
                            :commentable="$commentable" :auth-user="$authUser"
                            :content-type="$this->getContentType()" :comment-status="$commentStatus"
                            :permission-partition="$permissionPartition"
                            :can-add-comment="$canAddComment" :can-reply="$canReply"
                            :page-name="$childPageName"
                            page-type="manual"
                            :load-children="false"
                            :contained="false"
                            :key="'fi-components-sn-comment-children:' . $comment->id"
                        />
                    </div>
                @endif
            @endif
        </div>
    </div>

    <x-filament-actions::modals />
</div>