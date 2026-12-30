<?php

namespace Wsmallnews\Comment\Filament\Pages\Comment\Components;

use Filament\Facades\Filament;
use Filament\Pages\BasePage;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;
use Wsmallnews\Comment\Filament\Pages\Comment\Concerns\AuthorizesCommentPanelActions;
use Wsmallnews\Comment\Livewire\Concerns\ListsComments;
use Wsmallnews\Comment\Livewire\Concerns\ManagesComments;
use Wsmallnews\Support\Contracts\HasSnIdentifiable;
use Wsmallnews\Support\Livewire\Concerns\CanBeContained;

class Comments extends BasePage
{
    use AuthorizesCommentPanelActions;
    use CanBeContained;
    use ListsComments;
    use ManagesComments;

    /** Page partition; only an anchorless list reads it (a subject-anchored list ignores it). */
    #[Locked]
    public ?string $partition = null;

    /** Whether an anchorless list crosses every partition of the site. */
    #[Locked]
    public bool $allPartitions = false;

    protected string $view = 'sn-comment::filament.pages.comment.components.comments';

    public function mount(): void
    {
        static::authorizePanelPermission('viewAny', static::class, $this->getPanelPermissionOverrides());

        // 面板没有前端身份解析，操作人显式交给组件；不是可识别身份的面板用户仍可审核，只是不能以身份发言
        $user = Filament::auth()->user();

        if (! $this->hasAuthUser() && $user instanceof HasSnIdentifiable) {
            $this->authUser($user);
        }
    }

    /** 面板树看得到每一种状态；只有带主体的列表按主体锚定，其余按站点数据空间读取。 */
    protected function contextPartition(): ?string
    {
        return $this->allPartitions ? null : $this->partition;
    }

    /** The panel tree lists every status, so its expand count counts every reply. */
    protected function applyListCounts(Builder $query): Builder
    {
        return $query->withRepliesCount($this->getAuthUser(), visibleToViewer: false);
    }

    public function getViewData(): array
    {
        $pagination = $this->snPaginate($this->commentListQuery());

        // 附加喜欢状态
        $this->hasAuthUser() && $this->getAuthUser()->attachLikeStatus($pagination->items);

        return [
            'comments' => $pagination->items,
            'pagination' => $pagination,
        ];
    }
}
