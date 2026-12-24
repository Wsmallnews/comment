@php
    use Illuminate\Support\Arr;
@endphp

@if ($comment)
    @php
        $images = $comment->images
            ? Arr::map($comment->images, fn ($path) => files_url($path))
            : [];
    @endphp

    <div class="w-full flex flex-col gap-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <span class="sn-tip-text">#{{ $comment->id }} · {{ $comment->commenter_name ?: __('sn-comment::comment.anonymized') }}</span>
            <time class="sn-tip-text">{{ $comment->created_at->format('Y-m-d H:i') }}</time>
        </div>

        <x-sn-support::content
            :content-type="$comment->content_type"
            :content="$comment->raw_content"
        />

        @if (count($images))
            <x-sn-support::lightbox class="w-full" :galleries="$images" thumb-class="size-24" />
        @endif
    </div>
@else
    <div class="sn-tip-text">{{ __('sn-comment::comment.errors.comment_removed') }}</div>
@endif