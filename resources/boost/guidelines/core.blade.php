## Comment 包（wsmallnews/comment）

`wsmallnews/comment` 是一个多态评论系统，支持文本域、Markdown、富文本三种内容类型，深度集成 Filament 面板和 Livewire 前端。命名空间根为 `Wsmallnews\Comment`，Blade 视图前缀为 `sn-comment`，配置文件为 `config/sn/comment.php`。

### 核心架构

通过 `sn_comments` 表（主表）+ `sn_comment_contents` 表（格式化内容表）实现评论存储：

```
sn_comments                          sn_comment_contents
├── id                               ├── id
├── parent_id (自关联)                ├── contentable_type (多态)
├── commentable_type (多态关联主体)    ├── contentable_id
├── commentable_id                    ├── content (rich text/markdown)
├── commenter_type (多态评论者)        ├── content_type
├── commenter_id                     ├── team_id
├── be_replyer_type (多态被回复者)     ├── timestamps
├── be_replyer_id
├── content_type (text/markdown/richtext)
├── content (textarea 内容，格式化时为 null)
├── counter (JSON: like_num，preference 维护；评论数量实时查询)
├── status (normal/unaudited/hidden/rejected)
├── images (JSON，media 值对象数组，MediaCollectionCast)
├── options (JSON)
├── team_id
├── timestamps, softDeletes
```

**三组多态关联：**
- **commentable（评论主体）**：被评论的内容实体，使用 `Commentable` trait
- **commenter（评论者）**：发表评论的用户/模型，使用 `Commenter` trait  
- **beReplyer（被回复者）**：被回复的评论者，使用 `BeReplyer` trait

**自关联树形结构**：通过 `parent_id` 实现评论嵌套，所有子评论直接挂在顶层评论下（扁平化，非多层级树）。

### ContentType 支持

评论内容支持三种格式，通过 `ContentType` 枚举控制：

| 类型 | 存储位置 | 组件 | 说明 |
|---|---|---|---|
| `Textarea` | `sn_comments.content` | `Textarea` | 纯文本，默认类型 |
| `Richtext` | `sn_comment_contents.content` | `RichEditor` | 富文本，支持文件附件 |
| `Markdown` | `sn_comment_contents.content` | `MarkdownEditor` | Markdown 格式 |

格式化内容（Richtext/Markdown）通过 `commentContent()` 多态关联到 `sn_comment_contents` 表。评论模型 scope `with('commentContent')` 预加载格式化内容。

`CommentAction::editorSchema(?Comment $parentComment)` 根据 `$this->getContentType()` 选择编辑器（Textarea + 图片 / RichEditor / MarkdownEditor），写入统一交给 `CommentService::create()` / `reply()`。

### CommentStatus 枚举

`Wsmallnews\Comment\Enums\CommentStatus`（BackedEnum: string）：

| 状态 | 值 | 颜色 | 图标 |
|---|---|---|---|
| `Normal` | `normal` | primary | Heroicon::OutlinedCheckCircle |
| `Unaudited` | `unaudited` | warning | Heroicon::OutlinedDocumentCheck |
| `Hidden` | `hidden` | gray | Heroicon::OutlinedEyeSlash |
| `Rejected` | `rejected` | danger | Heroicon::OutlinedShieldExclamation |

评论模型的 scope：`normal()`、`unaudited()`、`hidden()`、`rejected()`、`visibleTo(?Model $viewer)`（所有 `normal` + 查看者自己的 `unaudited` / `rejected`；`hidden` 不向作者展示）。

默认状态由 `Utils::getDefaultCommentStatus()` 获取，对应配置 `sn.comment.default_status`。

### 数据空间（site + partition）

`sn_comments` 每行存一份主体所在 `site` + `partition` 的快照，读取永远只走三种锚点之一：

| 锚点 | 读取规则 |
|---|---|
| `commentable`（主体） | 走主体关联，只叠加租户规则，**不加** site / partition 条件：主体换了站点/分区，旧评论照样在列表里 |
| `commenter` / `beReplyer`（身份） | 身份没有自己的分区：前端平铺组件 `IdentityComments` 读页面分区（`partition` 属性，`allPartitions` 才跨分区）；面板由 `CommentResource` 的 commenter / beReplyer 筛选平铺查看 |
| 都没有 | 当前站点全部评论；只剩面板站点树（`CommentPage`）使用 |

写入不看页面、也不看当前站点：`site` / `partition` 取 `$commentable->getSiteKey()` / `getPartition()`，`team_id` 跟随主体的租户，均在 `CommentService` 写入时直接赋值。

行内动作（删除 / 审核）按 id 定位时统一走 `CommentAction::findComment()`，只在组件锚点范围内取记录，界面上的 id 拿不到别的评论。

### Model traits（关联侧）

评论系统通过三个 trait 建立模型的多态关联：

#### Commentable（被评论的内容模型）

`Wsmallnews\Comment\Models\Concerns\Commentable`：

@verbatim
```php
use Wsmallnews\Comment\Models\Concerns\Commentable;

$post->comments;                    // MorphMany 关联，获取所有评论
$post->comments()->normal();        // 带 scope 查询正常评论
```

物理删除主体是否连带删除评论，按当前站点插件 `options.cascade_delete.comment.{morphAlias}` 读取，未配置回落 `config('sn.comment.cascade_delete')`（默认 `false`）；软删除主体一律不触碰评论。
@endverbatim

#### Commenter（评论者模型）

`Wsmallnews\Comment\Models\Concerns\Commenter`：

@verbatim
```php
use Wsmallnews\Comment\Models\Concerns\Commenter;

$user->comments;                    // MorphMany 关联，获取用户所有评论
```
@endverbatim

#### BeReplyer（被回复者模型）

`Wsmallnews\Comment\Models\Concerns\BeReplyer`：

@verbatim
```php
use Wsmallnews\Comment\Models\Concerns\BeReplyer;

$user->beReplyerComments;           // MorphMany 关联，被回复的评论列表
```
@endverbatim

### Comment 模型

`Wsmallnews\Comment\Models\Comment`（继承 `SupportModel`，可通过 `config('sn.comment.models.comment')` 替换）。

**核心属性和关系：**

@verbatim
```php
class Comment extends SupportModel
{
    use HasPreferences;             // 一行引入 preference 能力（依赖 preference 包）
    use SoftDeletes;

    protected $table = 'sn_comments';

    protected $casts = [
        'counter' => CounterCast::class,
        'images' => MediaCollectionCast::class,
        'options' => 'array',
        'status' => CommentStatus::class,
        'content_type' => ContentType::class,
    ];

    // MorphTo 关联
    commentable()       // 评论主体
    commenter()         // 评论者
    beReplyer()         // 被回复者

    // 自关联树
    replies()           //  HasMany 子评论（用于计数、筛选和级联）
    parent()            //  BelongsTo 父评论

    // 格式化内容
    commentContent()    //  MorphOne 关联 CommentContent

    // Query Scopes
    scopeNormal()
    scopeUnaudited()
    scopeHidden()
    scopeRejected()
    scopeVisibleTo(?Model $viewer)
}
```
@endverbatim

**counter 字段**（`counter` JSON 列，需配合 `CounterCast`）：
- `like_num`：点赞数量（preference 维护）
- 评论数量不再写入 counter，一律实时查询 `replies()`；`CommentService` 只负责写入、事件与级联，不自行开启事务：前端 Filament Action 定义处 `->databaseTransaction()`（面板已开启自动事务），模型事件 / 命令在入口 `DB::transaction()`。

**点赞功能**：Comment 模型经 `HasPreferences` 聚合 trait 引入 preference 能力（含 `Likeable`），允许用户点赞评论。`toggleLike()` 操作在 Livewire 和 Filament 组件中均可使用。

### CommentContent 模型

`Wsmallnews\Comment\Models\CommentContent`（继承 `SupportModel`，可通过 `config('sn.comment.models.comment_content')` 替换）。

@verbatim
```php
class CommentContent extends SupportModel
{
    protected $table = 'sn_comment_contents';

    protected $casts = [
        'content_type' => ContentType::class,
    ];

    contentable()       // MorphTo 多态关联
    team()              // BelongsTo 租户
}
```
@endverbatim

`contentable` 的多态映射为 `'sn-comment' => Comment::class`，在 `CommentServiceProvider::packageBooted()` 中通过 `Relation::enforceMorphMap` 注册。

### Livewire 前端组件

三个前端组件均继承 `Wsmallnews\Comment\Livewire\Components\Base`（→ `Wsmallnews\Support\Livewire\Base`，使用站点上下文 trait）。

#### Comments（主体评论树 + 添加评论/回复）

`Wsmallnews\Comment\Livewire\Components\Comments`，注册名 `sn-comment::components.comments`（`Livewire::addNamespace('sn-comment', ...)` 自动发现 `Livewire/` 下组件）：

@verbatim
```php
use CanBeContained;
use CommentAction;          // 主体锚点 + 评论/回复操作（不能管理删除/审核）
use ListsComments;          // 分页 + 空态文案 + 重置分页事件 + applyListVisibility() 钩子
use InteractsWithActions;
use InteractsWithSchemas;
```
@endverbatim

属性：
- `$commentable`（?Model，必填）：评论主体；前端 `Comments::mount()` 在为空时抛 `CommentException`
- `$ids`（array）：限定顶级评论 id（详情弹框传根评论 id）
- `$parentId`（int，默认 0）：父级评论 ID
- `$loadChildren`（bool，默认 false）：是否自动加载子评论
- `$canAddComment`（bool，默认 true）：是否允许新增顶级评论
- `$canReply`（bool，默认 true）：是否允许回复；非 `normal` 评论始终只读

@endverbatim

列表每次渲染用 `snPaginate()` 重新读前「页码 × 每页」条，不跨请求保存评论集合；视图数据里的 `comments` 是当前已加载的评论。状态可见性由 `applyListVisibility()` 叠加 `Comment::visibleTo($this->getAuthUser())`：访客只看 `normal`，登录用户额外看到自己的 `unaudited` / `rejected`，`hidden` 不向作者展示；面板列表不叠加该 scope，显示全部状态。列表每次查询都 `with('commentContent')`，不依赖组件的 `contentType`。

只有 `parentId === 0` 的顶级列表在 `applyListCounts()` 中带 `Comment::withRepliesCount()`（`withCount(['replies as replies_count' => ...])`），前端按查看者可见性计数、面板计全部状态；计数通过 `initialRepliesCount` 锁定属性传给子级 `Comment`，子级不再逐条查询。`parentId !== 0` 的回复列表没有子级，直接传 `0`。前端组件不再声明 `partition` / `allPartitions`。

**使用示例：**

@verbatim
```blade
{{-- 在某文章页面显示评论树 --}}
<livewire:sn-comment::components.comments
    :commentable="$post"
    :content-type="\Wsmallnews\Support\Enums\ContentType::Textarea"
    :can-add-comment="true"
    :can-reply="true"
    :empty-label="'暂无评论'"
/>

{{-- 详情弹框：主体树只回复、不新增顶级评论 --}}
<livewire:sn-comment::components.comments
    :commentable="$root->commentable"
    :ids="[$root->id]"
    :load-children="true"
    :can-add-comment="false"
    :can-reply="true"
/>
```
@endverbatim

#### IdentityComments（身份平铺列表）

`Wsmallnews\Comment\Livewire\Components\IdentityComments`，注册名 `sn-comment::components.identity-comments`：

属性：
- `$identity`（Model，必填）：身份锚点；通过其 `Commenter` / `BeReplyer` 关联查询
- `$tab`（string，默认 `commenter`）：`commenter`（TA 发表的评论）/ `beReplyer`（回复 TA 的评论），用 `switchTab(string $tab)` 切换并重置分页
- `$partition`（?string，来自 `ScopedBySite`）、`$allPartitions`（bool，默认 false）：身份列表的数据空间
- `$authUser`：操作身份（`HasAuth`），用于 `visibleTo()` 与点赞
- `$contained`、分页属性与空态文案同上

查询不平铺层级：不加 `parent_id = 0`，评论与回复都直接出现在行里；每行支持查看内容弹框、点赞与查看详情弹框。查看详情取 `parent_id ?: id` 定位根评论，弹框内嵌 `<livewire:sn-comment::components.comments :commentable="root->commentable" :ids="[root->id]" :load-children="true" :can-add-comment="false" :can-reply="true">`；主体已删除时退化为只读展示当前单条。

#### Comment（单条评论展示 + 展开子评论 + 点赞）

`Wsmallnews\Comment\Livewire\Components\Comment`，注册名 `sn-comment::components.comment`：

属性：
- `$commentable`（?Model）：评论主体
- `$comment`（CommentModel）：当前评论实例
- `$initialRepliesCount`（?int，默认 null）：父级顶级列表聚合出的回复数；null 时回退为一次查询
- `$loadChildren`（bool，默认 false）：是否展开子评论

方法：
- `startLoadChildren()`：展开子评论
- `hiddenChildren()`：收起子评论
- `visibleRepliesCount()`：当前查看者可见的回复数（优先 `initialRepliesCount`）
- `toggleLike()`：点赞/取消点赞，未登录时发送失败通知

@verbatim
```blade
{{-- 往往在 comments 组件内部递归使用 --}}
<livewire:sn-comment::components.comment
    :commentable="$commentable"
    :comment="$comment"
    :load-children="false"
/>
```
@endverbatim

#### Base（公共基类）

`Wsmallnews\Comment\Livewire\Components\Base`：

@verbatim
```php
class Base extends BaseComponent    // Wsmallnews\Support\Livewire\Base
{
    // scope 由父类 Base 的 ScopedBySite 提供（站点派生）
}
```
@endverbatim

所有前端评论组件通过 Base 获得 `ScopedBySite` 能力（scope 由当前站点派生）。

### Filament 资源

CommentResource 提供评论的 CRUD 管理，支持站点/分区和插件配置：

```php
use Wsmallnews\Comment\Filament\Resources\Comments\BaseResource;

// BaseResource 已提供：
// - use ScopedQueries（applyScopeToQuery 自动过滤）
// - table() → CommentTable（含 contentColumn、morphColumn、morphFilter 等）
// - infolist() → 评论详情展示
// - getEloquentQuery() → 带 scope + 预加载关联
```

可配置的具体实现：

```php
use Wsmallnews\Comment\Filament\Resources\Comments\CommentResource;

// 在 PanelProvider 中注册
$panel->resources([CommentResource::class]);
```

### Filament 面板组件

Filament 面板中的评论组件直接继承 `Filament\Pages\BasePage`，更适合面板环境使用。

#### Comments（面板评论列表）

`Wsmallnews\Comment\Filament\Pages\Comment\Components\Comments`，注册名 `sn-comment-fi-comment-components::comments`：

使用 `CanBeContained` / `ListsComments` / `ManagesComments`（含 `CommentAction`），直接继承 `BasePage`。视图为 `sn-comment::filament.pages.comment.components.comments`。

属性：`$commentable`（主体树；为空即无锚点站点树）、`$partition` / `$allPartitions`（无锚点列表的站点数据空间）、`$ids`、`$parentId`、`$loadChildren`、`$canAddComment`、`$canReply`。面板列表不叠加可见性 scope，显示全部状态。

`commentQuery()` 只分两支：`$commentable` → `commentable->comments()`；否则 `CommentModel::query()`。`commentQueryContext()` 对主体查询只保留主体的 `tenant()` 规则，对无锚点查询叠加 `siteContext($this->contextPartition())`（`contextPartition()` = `$allPartitions ? null : $partition`）。身份平铺查看交给 Filament 评论 Resource 的 `commenter` / `beReplyer` 筛选。

#### Comment（面板单条评论）

`Wsmallnews\Comment\Filament\Pages\Comment\Components\Comment`，注册名 `sn-comment-fi-comment-components::comment`：

与 Livewire 版本功能相同，但继承 `BasePage`。视图为 `sn-comment::filament.pages.comment.components.comment`。

在 mount 时自动设置认证用户：`$this->authUser(Filament::auth()->user())`（仅当用户实现 `HasSnIdentifiable`）。展开回复的数量由 `initialRepliesCount` 传入（面板顶级列表聚合全部状态的 `replies_count`），未传时 `repliesCount()` 查询一次；管理动作来自 `ManagesComments`。

#### 面板 Widget 包装器

`Wsmallnews\Comment\Filament\Pages\Comment\Widgets\Comment`，视图为 `sn-comment::filament.pages.comment.widgets.comment`。仅用于有主体（`$record`）的记录页，记录即评论主体；无 `$record` 时不渲染，身份查询交给前端 `IdentityComments` 与面板资源筛选。

@verbatim
```blade
{{-- 在 Filament 页面中使用 --}}
<x-filament-widgets::widget>
    <livewire:sn-comment-fi-comment-components::comments
        :commentable="$record"
        content-type="richtext"
    />
</x-filament-widgets::widget>
```
@endverbatim

### Filament 页面

#### Base（页面基类）

`Wsmallnews\Comment\Filament\Pages\Comment\Base`：

@verbatim
```php
abstract class Base extends Page
{
    protected static ?string $slug = 'page-comments';
    protected static ?int $navigationSort = 1;
    protected string $view = 'sn-comment::filament.pages.comment.comment-page';

    // 可被子类覆盖的静态属性
    protected static ?string $emptyLabel = null;
    protected static ?string $emptyTipLabel = null;
    protected static ContentType $contentType = ContentType::Textarea;
    protected static ?CommentStatus $commentStatus = null;

    // 静态方法（翻译默认值）
    getModelLabel()           -> __('sn-comment::comment.comment_page.model_label')
    getPluralModelLabel()    -> __('sn-comment::comment.comment_page.plural_model_label')
    getTitle()               -> __('sn-comment::comment.comment_page.title')
    getNavigationLabel()     -> __('sn-comment::comment.comment_page.navigation_label')
    getNavigationGroup()     -> __('...global_default.navigation_group')
    getContentType()         -> Textarea
    getCommentStatus()       -> null
    getEmptyLabel()          -> __('...comment_page.no_comments')
    getEmptyTipLabel()       -> __('...comment_page.no_comments_description')
    getProperties()          -> ['emptyLabel' => ..., 'emptyTipLabel' => ...]
}
```
@endverbatim

#### CommentPage（面板页面）

`Wsmallnews\Comment\Filament\Pages\Comment\CommentPage`（final class）：

继承 `Base`，注册到 Filament 面板。使用 `BelongsToParent`、`BelongsToTenant`、`HasGlobalSearch`、`HasLabels`、`HasNavigation`、`HasCustomProperties` traits。

核心方法覆盖：
- `getPartition()` → 从注册声明读取；站点从当前 `SiteContext` 取（panel 即站点）
- `getContentType()` → 优先从自定义属性读取
- `getCommentStatus()` → 仅从自定义属性读取
- `getEmptyLabel()` / `getEmptyTipLabel()` → 优先从自定义属性，fallback 到 parent

### Livewire Concerns（Traits）

#### CommentAction（核心操作逻辑）

`Wsmallnews\Comment\Livewire\Concerns\CommentAction`：

提供评论/回复 Action 与编辑表单：

- `commentAction()` / `replyAction()`：前端新增评论 / 回复
- `ManagesComments` 另外提供面板用的 `filamentCommentAction()` / `filamentReplyAction()` / `filamentDeleteAction()` / `filamentStatusAction()`
- `commentQuery()`：`$commentable` → 主体关联；否则无锚点整站查询（只给面板站点树/弹框用）
- `commentQueryContext(Builder)`：无锚点查询叠加 `siteContext($this->contextPartition())`
- `findComment($key)`：行内动作按 id 定位的唯一入口，只在当前锚点范围内取记录
- `composeCommentAction()`：可见性与服务端 `writeComment()` 双重守卫；`canReply` 与 `canAddComment` 分开控制，回复只允许挂在 `normal` 评论上
- `editorSchema(?Comment $parentComment)`：按 `getContentType()` 生成 Textarea+图片 / RichEditor / MarkdownEditor 表单
- `writeComment()`：授权后统一调用 `CommentService::create()` / `reply()` 并派发 Livewire 事件

编辑器类型由 support 包的 `HasContentType` 提供（`getContentType()` / `isFormattedContent()`，`contentType` 不锁定），`CommentAction` 与面板 Widget 覆写 `defaultContentType()` 取 `Utils::getDefaultContentType()`；`commentStatus` 由 `HasCommentStatus` 提供。

#### 其他 Concerns

| Trait | 文件 | 说明 |
|---|---|---|
| `CanAddComment` | `Livewire\Concerns\CanAddComment` | `$canAddComment = true` / `$canReply = true`，分开控制新增顶级评论与回复 |
| `HasCommentStatus` | `Livewire\Concerns\HasCommentStatus` | `$commentStatus = null`，用于设置评论发布后的默认状态 |

### Service Provider

`Wsmallnews\Comment\CommentServiceProvider`（继承 `PackageServiceProvider`）：

**配置：**
- 名称：`sn-comment`
- 视图前缀：`sn-comment`
- 命令：`CommentInstallCommand`
- 迁移：`create_sn_comments_table`、`create_sn_comment_contents_table`
- 翻译：自动加载 `resources/lang/` 目录
- 视图：`hasViews('sn-comment')`

**`packageBooted()` 中的注册：**

@verbatim
```php
// 模型别名
Relation::enforceMorphMap(['sn-comment' => Utils::getCommentModel()]);

// Livewire 前端组件（自动发现 Livewire/ 目录）
Livewire::addNamespace(namespace: 'sn-comment', classNamespace: 'Wsmallnews\Comment\Livewire');
// → sn-comment::components.comments / sn-comment::components.comment / sn-comment::components.identity-comments

// Filament 面板组件（自动发现 Filament/Pages/Comment/Components/ 目录）
Livewire::addNamespace(
    namespace: 'sn-comment-fi-comment-components',
    classNamespace: 'Wsmallnews\Comment\Filament\Pages\Comment\Components'
);
// → sn-comment-fi-comment-components::comments / sn-comment-fi-comment-components::comment

// 模块身份登记（ModuleRegistry，plugin: null：本包没有 Filament 插件）
ModuleRegistry::register(new Module(id: 'sn-comment', namespace: 'Wsmallnews\Comment', plugin: null));
```
@endverbatim

面板接入资源 / 页面由宿主 panel 自己声明：`$panel->resources([CommentResource::class])->pages([CommentPage::class])`。

### 配置

`config/sn/comment.php`：

@verbatim
```php
return [
    'default_content_type' => ContentType::Textarea,
    'default_status' => CommentStatus::Normal,
    'models' => [
        'comment' => Models\Comment::class,         // 可替换
        'comment_content' => Models\CommentContent::class,  // 可替换
    ],
];
```
@endverbatim

### Utils 工具类

`Wsmallnews\Comment\Support\Utils` — 全部为静态方法：

| 方法 | 说明 |
|---|---|
| `getConfig(?string $name, $default)` | 读取 `sn.comment` 配置（dot notation） |
| `getCommentModel()` | `getModel('comment')` 快捷方式 |
| `getCommentContentModel()` | `getModel('comment_content')` 快捷方式 |
| `getDefaultContentType()` | 默认评论内容类型 |
| `getDefaultCommentStatus()` | 默认评论状态 |
| `getModel(string $name, bool $shouldException = true)` | 获取配置的模型类名，`false` 时不抛异常 |

上传目录统一调用 `Wsmallnews\Support\Support\Utils::getFileDirectory('comment/comments')`，路径为 `sn/{site}/comment/comments/{Ymd}`，包内不再提供 `getFileDirectory()`。评论图片是内容素材，使用 `MediaPicker`（写入素材库，多值 `maxCount(9)`）；视图读取统一走 `media_urls($comment->images)`。

### Testing

`Wsmallnews\Comment\Testing\TestsComment` trait，用于测试中辅助评论相关操作。

### Facade

`Wsmallnews\Comment\Facades\Comment`，accessor 为 `CommentService::class`（写入口，不再有 recount 方法）。

### 正确命名空间速查

| 类别 | 命名空间 |
|---|---|
| Comment 模型 | `Wsmallnews\Comment\Models\Comment` |
| CommentContent 模型 | `Wsmallnews\Comment\Models\CommentContent` |
| Commenter trait | `Wsmallnews\Comment\Models\Concerns\Commenter` |
| Commentable trait | `Wsmallnews\Comment\Models\Concerns\Commentable` |
| BeReplyer trait | `Wsmallnews\Comment\Models\Concerns\BeReplyer` |
| Livewire 前端组件 | `Wsmallnews\Comment\Livewire\Components\` |
| Livewire Base | `Wsmallnews\Comment\Livewire\Components\Base` |
| Livewire Concerns | `Wsmallnews\Comment\Livewire\Concerns\` |
| Filament 页面组件 | `Wsmallnews\Comment\Filament\Pages\Comment\Components\` |
| Filament Widgets | `Wsmallnews\Comment\Filament\Pages\Comment\Widgets\` |
| Filament 页面 | `Wsmallnews\Comment\Filament\Pages\Comment\Base` / `CommentPage` |
| CommentStatus | `Wsmallnews\Comment\Enums\CommentStatus` |
| Utils | `Wsmallnews\Comment\Support\Utils` |
| Facade | `Wsmallnews\Comment\Facades\Comment` |
| 异常 | `Wsmallnews\Comment\Exceptions\CommentException` |

### 常见错误

- **评论主体模型必须 use `Commentable` trait**，否则 `$post->comments()` 关联查询不存在。
- **评论者模型需要实现 `HasSnIdentifiable`（提供 `getSnName()` / `getSnAvatarUrl()`）**，`CommentService` 创建评论时会调用它们填充 `commenter_name` / `commenter_avatar_url`。
- **`CanPagination` 已包含 `WithPagination`**，不要在 Livewire/Filament 组件中重复 `use WithPagination`。
- **`counter` 字段使用 JSON 格式**，模型中配合 support 包的 `CounterCast`：`'counter' => CounterCast::class`。评论数量实时查询 `replies()`，`counter` 只保留 preference 维护的 `like_num`。
- **评论列表查询总是 `with('commentContent')`**：每行评论自带 `content_type`，与组件传入的 `contentType`（编辑器输入类型）无关。
- **`content` 字段在格式化模式下为 null**：Richtext/Markdown 内容存储在 `sn_comment_contents` 表，`sn_comments.content` 仅在 Textarea 模式下使用；模板展示统一传 `:content-type="$comment->content_type" :content="$comment->raw_content"`（`raw_content` 按类型取对应字段），由 support 的 `x-sn-support::content` 渲染并默认净化；不要写死 `Textarea` 传预先渲染的 HTML。
- **授权分两层**：`CommentPolicy` 只服务 `CommentResource`，继承通用 `PanelResourcePolicy`，仅补 `audit()`，按 active resource registration 的分区调 `checkActiveResource()`，没有作者 `owns()` 绕过；面板 `CommentPage` / `CommentWidget` / 评论组件使用 `AuthorizesPanelPage` / `AuthorizesPanelWidget` 与 `AuthorizesCommentPanelActions`——`filamentComment` / `filamentReply` 映射 `create`，`filamentDelete` 映射 `delete`，`filamentStatus` 映射 `audit`。`CommentResource` / `CommentPage` 按各自 registration partition 生成并校验权限节点，`CommentWidget` 固定自身模块 `main` 分区；动作组件通过 `permissionPartition` 接收宿主权限分区（Widget 传 `main`，Page 传页面注册分区，Resource 树弹窗传资源注册分区）并向子评论组件透传；数据分区不要当作资源权限分区。前台发表/回复只校验登录身份、`canAddComment` / `canReply`、父评论状态等业务规则，不经过 Gate/Policy；评论没有编辑功能，不注册 `update` 节点。
- **面板组件 mount 时需设置 authUser**：`$this->hasAuthUser() || $this->authUser(Filament::auth()->user())`，否则 `CommentAction` 中的认证检查会失败。
- **`sn-comment` morph map**：在 `CommentServiceProvider::packageBooted()` 中通过 `Relation::enforceMorphMap` 注册，确保所有多态查询使用别名而非全类名。
- **`Utils::getModel()` 默认会抛异常**，传递 `false` 作为第二个参数以允许返回 `null`。
- **`Utils` 所有方法都是静态的**，使用 `Utils::getConfig()` 而非 `(new Utils)->getConfig()`。