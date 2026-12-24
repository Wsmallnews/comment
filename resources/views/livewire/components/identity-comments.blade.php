@php
    use Filament\Support\Icons\Heroicon;
    use Wsmallnews\Comment\Livewire\Components\IdentityComments;
@endphp

<div class="w-full @container">
    <div @class([
        'sn-container' => $contained,
        'w-full flex flex-col',
    ])>
        {{-- 身份锚定的平铺列表：上面用 tabs 切换锚点，下面是无层级的评论行 --}}
        <div class="sn-list-header">
            {{-- 剥掉 fi-tabs 自带的容器外观（白底/边框/阴影/内边距/居中 margin），只保留 tab 悬停与激活态 --}}
            <x-filament::tabs label="comment-tabs" class="min-w-0 mx-0! bg-transparent! shadow-none! ring-0! rounded-none! p-0!">
                <x-filament::tabs.item
                    wire:click="switchTab('{{ IdentityComments::TAB_COMMENTER }}')"
                    :active="$tab === IdentityComments::TAB_COMMENTER"
                    class="sn-tabs-item-vivid"
                    style="{{ sn_badge_color('primary', 'solid', asVariables: true)['style'] }}"
                >
                    {{ __('sn-comment::comment.flat_list.written') }}
                </x-filament::tabs.item>
                <x-filament::tabs.item
                    wire:click="switchTab('{{ IdentityComments::TAB_BE_REPLYER }}')"
                    :active="$tab === IdentityComments::TAB_BE_REPLYER"
                    class="sn-tabs-item-vivid"
                    style="{{ sn_badge_color('primary', 'solid', asVariables: true)['style'] }}"
                >
                    {{ __('sn-comment::comment.flat_list.replied') }}
                </x-filament::tabs.item>
            </x-filament::tabs>
        </div>

        <x-sn-support::pagination :pagination="$pagination">
            <div class="w-full flex flex-col divide-y divide-gray-100 dark:divide-gray-800/70">
                @foreach ($comments as $comment)
                    @include('sn-comment::livewire.components.identity-comments.comment-row', ['comment' => $comment])
                @endforeach
            </div>

            <x-slot:empty>
                <x-sn-support::empty
                    :icon="Heroicon::OutlinedChatBubbleLeftRight"
                    icon-color="gray"
                    :heading="$this->getEmptyLabel()"
                    :description="$this->getEmptyTipLabel()"
                    :contained="false"
                />
            </x-slot:empty>
        </x-sn-support::pagination>
    </div>

    <x-filament-actions::modals />
</div>