# Changelog

All notable changes to `comment` will be documented in this file.

## 2.0.0 - Unreleased

### Breaking Changes

- 只支持 Filament 5（`filament/filament ^5.0`，随之要求 Livewire 4），Laravel 12 / 13。CI 矩阵为 PHP 8.3 / 8.4（Pest 4 需要 8.3+），测试依赖不再声明装不出来的 `^3.0` 备选。
- `sn_comments` 删除 `from_district` 列，索引改为 `(site, partition, status)`。本包不发增量迁移，已建表的站点需要 `migrate:fresh` 或手工对齐。
- 删除空壳类 `Wsmallnews\Comment\Comment` 与 `Services/CommentCounterService`：`Comment` Facade 现在指向 `CommentService`，模型观察者只负责事件与级联，评论数量不再落库。
- 评论数量改为实时查询：删除 `CommentCounters` 与 `CommentService::recount()`，`counter` JSON 字段仅保留给 preference 维护的 `like_num`；前端树按可见性统计回复数，面板树与详情页按实际回复行计数。
- 删除 / 审核动作只存在于面板组件（`Filament\Pages\Comment\Components\*`）；前端 `Livewire\Components\*` 只保留评论与回复。
- 组件在挂载时拿到的属性一律 `#[Locked]`（`commentable` / `identity` / `comment` / `contentType` / `commentStatus` / `canAddComment` / `canReply` / `partition` / `allPartitions` / `parentId` / `initialRepliesCount` / `ids`），客户端改不了（`partition` / `allPartitions` 仅保留在 `IdentityComments` 与面板站点树）。
- 评论内容不再原样输出：普通文本转义，富文本与 Markdown 经 support 的白名单净化（见 Security Fixes）。
- 移除 `properties` 属性包（support 的 `HasProperties` trait）：列表、Widget 的空态文案改为直接属性 `emptyLabel` / `emptyTipLabel`，评论页基类的 `getProperties()` 一并删除。

### Added

- `CommentService`：评论领域的唯一写入口，不依赖任何 Livewire 组件；事务由调用入口负责，领域事件在最外层事务提交后派发。`create` / `reply` / `changeStatus` / `delete` / `restore` / `deleteForCommentable`，并可通过门面 `Comment` 调用。
- 审核扩展点 `CommentService::auditUsing()`：宿主注册一个闭包决定新评论的起始状态，后注册者生效。
- Laravel 领域事件，事务提交后派发：`CommentCreated` / `CommentStatusChanged` / `CommentDeleted` / `CommentRestored`。
- 默认授权策略 `CommentPolicy`（经 `Gate::policy()` 登记到评论模型）：登录身份可评论，作者或面板用户可删除，面板用户可审核与恢复，任何人不可彻底删除。宿主登记自己的策略即可覆盖。
- 主体物理删除是否连带删除评论改为站点插件配置：`FrontendConfig::options()` 的 `cascade_delete.comment.{morphAlias}`，未配置时回落 `config('sn.comment.cascade_delete')`（默认关闭）；移除 `Commentable::commentsFollowSubject()` 及 `sn.cms.options.comments.post.comments_follow_subject`。主体软删除一律不触碰评论。`Commenter` 不再在身份删除时改写评论快照字段。
- 回复随根评论删除、随根评论恢复：被根评论带走的回复打 `options.reply_removed_with_root` 标记，被主体带走的评论打 `options.removed_with_subject` 标记，恢复时只还原这些，单独删除的保持删除。
- 自动审核支持 `sn.comment.schedule_auto_audit.delay_minutes`：评论在 `unaudited` 停留超过该时长才被定时任务发布。
- 前端身份平铺组件 `IdentityComments`（`sn-comment::components.identity-comments`）：以 `identity` 锚定，用 tabs 在「TA 发表的评论（commenter）」与「回复 TA 的评论（beReplyer）」间切换，平铺展示不区分层级；每行支持查看内容弹框、点赞、查看详情弹框（打开该评论所属根评论的主体评论树，只能回复、不提供添加评论入口）。
- `Comment` 模型新增 `replies()` 关系、`rejected()` scope、`visibleTo(?Model $viewer)` scope 与 `withRepliesCount(?Model $viewer = null, bool $visibleToViewer = true)` 聚合 scope：访客及他人只看 `normal`，登录用户额外可见自己的 `unaudited` / `rejected`，`hidden` 不向作者展示；顶级列表用 `withCount` 一次带出 `replies_count`，通过 `initialRepliesCount` 传给单条 `Comment`，消除逐条评论查询回复数的 N+1；`parentId !== 0` 的回复列表没有子级，直接传 `0`。
- `canReply` 开关：回复与新增评论分开控制；详情弹框设置 `canAddComment=false` + `canReply=true`，仅 `normal` 评论可回复，非正常状态只读。
- 删除评论主体的详情弹框退化为只读当前单条评论。

### Changed

- 评论行存 `site` + `partition` 快照，`team_id` 跟随主体租户；写入时由 `CommentService` 直接赋值 `site` / `partition` / `team_id`，组件和当前站点都不再参与推导；移除 `Comment` / `CommentContent` 的 `creating` 租户兜底钩子。
- 读取按锚点分三种：主体锚定只叠加 `tenant()`（主体换站点/分区后旧评论仍在）；身份锚定（前端 `IdentityComments`）按页面分区（`partition` 属性 + `allPartitions`），面板由 `CommentResource` 的 commenter / beReplyer 筛选平铺查看；无锚点只剩面板站点树（`CommentPage`），按站点数据空间读取。
- 列表查询收口到 `CommentAction::commentQuery()` / `commentQueryContext()`，前端与面板列表共用主体/无锚点查询；`ListsComments` 承载分页、空态文案、重置分页事件与可见性钩子 `applyListVisibility()`。
- 合并重复的子评论关联：删除 `children()`，统一使用 `replies()`（级联删除、恢复与计数共用）。
- 面板列表显示所有状态的评论；前端列表通过 `visibleTo()` 按查看者过滤状态（访客与面板树逻辑互不影响）。
- 前端 `Comment` / `Comments` 移除无用的 `partition` / `allPartitions` 属性与透传（主体锚定列表不读数据空间）；`ListsComments` 的两个属性移到面板 `Components\Comments`（无锚点站点树使用），`IdentityComments` 保留自己的两个属性。面板 `viewRelated` 弹窗改用 `partition` 属性，不再传已删除的 `scope-type` / `scope-id`。
- 授权策略接入 Shield/Spatie 权限名：仅在面板上下文且用户提供 `checkPermissionTo()` 时按 `view_any_comment` / `view_comment` / `delete_comment` / `delete_any_comment` / `audit_comment` / `restore_comment` / `restore_any_comment` 判定，非面板上下文（如前端的 User / Member）或无权限 API 时回退默认规则，避免前台非管理员用户被后台权限拦截；前台发表评论不检查 `create_comment`，评论无编辑能力不设 `update_comment`；`CommentPage`、评论 Widget 与资源列表共用 `view_any_comment`，自定义 `viewRelated` 与内容弹框补 `view` 授权。
- `IdentityComments` 子视图收拢到 `livewire/components/identity-comments/`；平铺行改用 `collapse-content` 默认折叠长内容，主体删除的详情弹框复用只读评论行（隐藏操作区与主体行）。
- 删除 comment 包的 `HasCommentContentType`，改用 support 的 `HasContentType`（`CommentAction` 与面板 Widget 覆写 `defaultContentType()` 跟随 `sn.comment.default_content_type`）；`contentType` 不再锁定，编辑器、写入与弹框宽度统一走 `getContentType()`。
- 组件注册名改为 `Livewire::addNamespace()` 自动发现：`sn-comment::components.comments` / `sn-comment::components.comment` / `sn-comment::components.identity-comments`、`sn-comment-fi-comment-components::comments` / `sn-comment-fi-comment-components::comment`。
- 评论表格的 morph 过滤选项只从资源自身的数据空间取，不再把别的站点 / 分区 / 租户的类型带进候选；表格通过 `CommentTable::configure($table, static::class)` 接入，资源类不再写死。
- Widget 定位为有主体（`$record` 即评论主体）的评论树：移除 `widgetType` / `TYPES` / `TYPE_COMMENTABLE` 与未知类型校验，无 `$record` 时不渲染；`widgets/comment.blade.php` 补传 `canReply`，`comment-page.blade.php` 显式传 `canAddComment=false`、`canReply=false`（无主体站点树不新增、不回复）。
- `default_content_type` 配置开始生效（未传 `contentType` 时取它）；文本域内容在入口处校验 `maxLength`（2048，对应列宽）。
- 图标统一为 `Heroicon::Outlined*`（导航选中态的 `activeNavigationIcon` 保持实心）；配置文件注释改为英文。

### Fixed

- 存储型 XSS：`x-sn-support::content` 以 `{!! !!}` 输出评论内容，访客写入的 HTML 会被原样执行。现在内容统一经 support `ContentRenderer` 按真实类型净化后再输出，并删除不再使用的 `Comment::renderedContent` / `Comment::commenterLabel` 访问器（视图直接读取 `commenter_name` 并回退匿名文案）。
- 面板的删除 / 审核动作挂在前端组件上且不校验登录，匿名请求即可删除或审核任意评论。现在这些动作只存在于面板组件，动作执行时再过一次 Gate。
- `canAddComment=false` 只隐藏按钮，服务端不拦截。现在动作执行时会再次检查；组件上的开关属性已锁定。
- 评论计数由各调用方手工增减，`decrementJson` 在 SQLite 上直接报错；改为实时查询回复行，`counter` JSON 只保留 preference 维护的 `like_num`，宿主无需维护评论数量。
- 评论者锚定的列表调用不存在的 `beReplyComments()`，渲染即报错（应为 `beReplyerComments()`）。
- 删除 / 审核动作用 `Utils::getCommentModel()::find($key)` 直接查库，客户端给一个 id 就能删掉别的评论；现在统一走 `findComment()`，只在本组件锚点范围内取记录。
- 回复时上级评论同样只在锚点范围内查，回复 `parent_id` 不会再挂到别的评论树下。
- 前端 `Comments` 的 `$commentable` 声明为不可空，只按评论者渲染时访问属性直接报错；现已改为 `?Model`。
- 面板单条评论组件在未登录时 `toggleLike()` 空指针。
- 自动审核任务维护游标且不读延迟配置，未到审核窗口的评论也会被发布。

### Security

- 内容净化与渲染统一到 support：删除 comment 包内手写的 `HtmlSanitizer` 与 `ContentRenderer`，评论净化改由 `Wsmallnews\Support\Features\Content\ContentSanitizer`（基于 `symfony/html-sanitizer`）承担，展示改由 support 的 `ContentRenderer` / `x-sn-support::content` 按评论真实 `content_type` 与 `raw_content`（富文本/Markdown 读 `commentContent`，纯文本读 `content`）渲染并默认过滤；移除模板中写死 `Textarea` 借分支的写法。

## 1.0.5 - 2026-09-09

- 状态枚举图标统一为 outlined，表格补充状态 badge 与时间筛选。
- 模型增加 `keywordSearchFields` 供多态搜索使用；列表查询的 `with` 移到表格层。
- 上传字段改为 `plainUpload`；`HasSnSubject` 移除 `getSnSubjectHrefUrl`；采用 support 最新模式的自定义样式。

## 1.0.4 - 2026-07-22

- 资源注册改用官方 `ResourceConfiguration`，移除 filament-plugin-essentials 依赖。
- 新增评论详情页优化与被回复者列，修复查看关联评论弹窗。
- 评论默认只能删除，不可恢复、不可彻底删除。
- 评论写入记录 activitylog；模型实现 `HasSnSubject`。

## 1.0.3 - 2026-07-04

- 新增评论 Resource（表格、详情）；`CommentStatus` 增加 `Rejected`。
- 评论组件增加 `ids` 属性与查询指纹，改用 `Livewire::addNamespace` 注册。
- 同时记录 `total_comment_num` / `comment_num` 并同步到评论主体；支持定时任务自动审核。

## 1.0.2 - 2026-05-30

- 支持 Filament 5；前端组件基类改为 support 的 `Base`。
- 多语言语言包；后台可添加评论、删除与审核状态。
- 自定义安装命令；`HasProperties` 独立成 trait；配置增加默认内容类型、默认评论页与评论组件。

## 1.0.1 - 2026-05-09

- 评论支持文本域 / 富文本 / Markdown 三种内容类型，统一用 `content_type` 枚举，格式化内容存 `sn_comment_contents`。
- 评论增加点赞能力（基于 preference），计数存 `counter` JSON 字段；评论列表展示图片，点赞需登录。

## 1.0.0 - 2026-04-11

- initial release
