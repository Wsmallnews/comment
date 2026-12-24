@php
    use Filament\Support\Icons\Heroicon;
    use Illuminate\Support\Arr;
    use Wsmallnews\Comment\Enums\CommentStatus;
    use Wsmallnews\Support\Helpers\FilamentModelHelper;

    $showActions ??= true;
    $showSubject ??= true;
    $wireKey ??= $comment->id;

    $commentable = $comment->commentable;
    $subjectLabel = $comment->commentable_type ? FilamentModelHelper::getTypeLabel($comment->commentable_type) : null;
    $subjectTitle = $commentable
        ? FilamentModelHelper::getTitle($commentable)
        : __('sn-comment::comment.flat_list.subject_removed');
    $images = $comment->images
        ? Arr::map($comment->images, fn ($path) => files_url($path))
        : [];
@endphp

<article class="sn-link sn-padded group flex gap-3 @md:gap-4" wire:key="sn-identity-comment-{{ $wireKey }}">
    <div class="w-10 h-10 shrink-0 rounded-full overflow-hidden bg-gray-100 dark:bg-gray-800">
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

    <div class="flex-1 min-w-0 flex flex-col gap-2">
        {{-- 第一行：评论者、被回复者、状态徽标、时间 --}}
        <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
            <span class="sn-content-text font-medium">{{ $comment->commenter_name ?: __('sn-comment::comment.anonymized') }}</span>

            @if ($comment->be_replyer_id)
                <x-filament::icon :icon="Heroicon::OutlinedPlay" class="sn-tip-text w-3 h-3" aria-hidden="true" />
                <span class="sn-tip-text">{{ $comment->be_replyer_name ?: __('sn-comment::comment.anonymized') }}</span>
            @endif

            @if ($comment->status !== CommentStatus::Normal)
                @php
                    $statusBadge = sn_badge_color($comment->status->getColor());
                @endphp
                <span class="sn-badge {{ $statusBadge['class'] }}" style="{{ $statusBadge['style'] }}">
                    <x-filament::icon :icon="$comment->status->getIcon()" class="w-3 h-3" aria-hidden="true" />
                    {{ $comment->status->getLabel() }}
                </span>
            @endif

            <time class="sn-tip-text ml-auto shrink-0" title="{{ $comment->created_at }}">{{ $comment->created_at->diffForHumans() }}</time>
        </div>

        @if ($showSubject)
            {{-- 第二行：所属主体 --}}
            <div class="flex items-center gap-1.5 min-w-0">
                <x-filament::icon :icon="Heroicon::OutlinedDocumentText" class="sn-tip-text size-3.5 shrink-0" aria-hidden="true" />
                @if ($subjectLabel)
                    <span class="sn-badge sn-badge-primary">{{ $subjectLabel }}</span>
                @endif
                <span class="sn-tip-text truncate">{{ $subjectTitle }}</span>
            </div>
        @endif

        {{-- 第三行：内容预览 + 图片 --}}
        <div class="w-full flex flex-col gap-2">
            <x-sn-support::collapse-content
                :content-type="$comment->content_type"
                :content="$comment->raw_content"
                :max-height="160"
            />

            @if (count($images))
                <x-sn-support::lightbox class="w-full" :galleries="$images" thumb-class="size-16" />
            @endif
        </div>

        @if ($showActions)
            {{-- 第四行：查看内容、点赞、查看详情 --}}
            <div class="sn-tip-text flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-4">
                <button
                    type="button"
                    class="sn-tip-text sn-hover inline-flex items-center gap-1 cursor-pointer"
                    wire:click="mountAction('viewContent', { id: {{ $comment->id }} })"
                >
                    <x-filament::loading-indicator class="size-3.5" wire:loading wire:target="mountAction('viewContent', { id: {{ $comment->id }} })" />
                    <x-filament::icon :icon="Heroicon::OutlinedEye" class="size-3.5" wire:loading.remove wire:target="mountAction('viewContent', { id: {{ $comment->id }} })" aria-hidden="true" />
                    {{ __('sn-comment::comment.flat_list.view_content') }}
                </button>

                <button
                    type="button"
                    class="sn-tip-text sn-hover inline-flex items-center gap-1 cursor-pointer"
                    wire:click="toggleLike({{ $comment->id }})"
                >
                    <x-filament::loading-indicator class="size-3.5" wire:loading wire:target="toggleLike({{ $comment->id }})" />
                    {{-- Liked state is told by colour: only outlined icon constants are allowed --}}
                    <x-filament::icon
                        :icon="Heroicon::OutlinedHeart"
                        :class="'size-3.5' . ($comment->has_liked ? ' text-red-500' : '')"
                        wire:loading.remove
                        wire:target="toggleLike({{ $comment->id }})"
                    />
                    <span>{{ $comment->counter['like_num'] ?? 0 }}</span>
                </button>
            </div>

            <button
                type="button"
                class="sn-tip-text sn-hover inline-flex items-center gap-1 cursor-pointer font-medium"
                wire:click="mountAction('viewDetail', { id: {{ $comment->id }} })"
            >
                <x-filament::loading-indicator class="size-3.5" wire:loading wire:target="mountAction('viewDetail', { id: {{ $comment->id }} })" />
                <span wire:loading.remove wire:target="mountAction('viewDetail', { id: {{ $comment->id }} })" class="inline-flex items-center gap-1">
                    {{ __('sn-comment::comment.flat_list.view_detail') }}
                    <x-filament::icon :icon="Heroicon::OutlinedChevronRight" class="size-3.5" aria-hidden="true" />
                </span>
            </button>
            </div>
        @endif
    </div>
</article>