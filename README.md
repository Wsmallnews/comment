# Comment: a commenting system for Laravel + Filament

[![Latest Version on Packagist](https://img.shields.io/packagist/v/wsmallnews/comment.svg?style=flat-square)](https://packagist.org/packages/wsmallnews/comment)
[![GitHub Tests Action Status](https://img.shields.io/github/actions/workflow/status/wsmallnews/comment/run-tests.yml?branch=main&label=tests&style=flat-square)](https://github.com/wsmallnews/comment/actions?query=workflow%3Arun-tests+branch%3Amain)
[![GitHub Code Style Action Status](https://img.shields.io/github/actions/workflow/status/wsmallnews/comment/fix-php-code-style-issues.yml?branch=main&label=code%20style&style=flat-square)](https://github.com/wsmallnews/comment/actions?query=workflow%3A"Fix+PHP+code+style+issues"+branch%3Amain)
[![Total Downloads](https://img.shields.io/packagist/dt/wsmallnews/comment.svg?style=flat-square)](https://packagist.org/packages/wsmallnews/comment)

A commenting system for Laravel + Filament. Any Eloquent model can be commented on and any identity can comment. It ships two-level replies, likes, plain text / rich text / Markdown content, a front-end Livewire list and a Filament panel, and it fits multi-site, multi-tenant data spaces.

## Requirements

| | |
| --- | --- |
| PHP | 8.2 or later |
| Laravel | 12 or 13 |
| Filament | 5 (it requires Livewire 4) |
| [wsmallnews/support](https://github.com/wsmallnews/support), [wsmallnews/preference](https://github.com/wsmallnews/preference) | `^1.0` (sites and data spaces, likes) |

## Overview

- **Polymorphic subjects and authors**: any model can be commented on (`Commentable`), any identity can comment (`Commenter`) or be replied to (`BeReplyer`)
- **Two-level replies**: a reply hangs under the root comment and names the comment it answers
- **Likes**: through the preference package
- **Three content types**: plain text, rich text and Markdown, each rendered safely
- **Four statuses**: `normal`, `unaudited`, `hidden`, `rejected`, with a hook that decides where a new comment starts
- **Data spaces**: a comment carries the `site` + `partition` of its subject and belongs to its subject's tenant
- **One write path**: `CommentService` writes and announces every change in one transaction
- **Front end and panel**: a Livewire list for visitors, Filament components with moderation for the panel

## Installation

```bash
composer require wsmallnews/comment:^2.0
```

The install command installs the packages comment depends on, publishes the config file and the migrations, and asks whether to run them:

```bash
php artisan sn-comment:install
```

To publish only the config file, only the migrations, the translations or the views:

```bash
php artisan vendor:publish --tag="sn-comment-config"
php artisan vendor:publish --tag="sn-comment-migrations"
php artisan vendor:publish --tag="sn-comment-translations"
php artisan vendor:publish --tag="sn-comment-views"
```

This is the content of the published config file `config/sn/comment.php`; the keys live under `sn.comment`:

```php
use Wsmallnews\Comment\Enums\CommentStatus;
use Wsmallnews\Comment\Models;
use Wsmallnews\Support\Enums\ContentType;

return [
    // Content type of a new comment when nothing else says so.
    'default_content_type' => ContentType::Textarea,

    // Status a new comment is published under when nothing else says so.
    'default_status' => CommentStatus::Normal,

    // Custom models.
    'models' => [
        'comment' => Models\Comment::class,
        'comment_content' => Models\CommentContent::class,
    ],

    // Scheduled task that publishes comments left `unaudited`.
    'schedule_auto_audit' => [
        'enabled' => false,
        'frequency' => 'everyFiveMinutes',

        // How long a comment stays `unaudited` before the task publishes it.
        'delay_minutes' => 10,

        'without_overlapping' => true,
        'overlapping_expire_minutes' => 10,
    ],
];
```

## Data space

A comment stores the `site` + `partition` snapshot of the subject it belongs to, and the row is only ever read through one of three anchors:

| Anchor | Read rule |
| --- | --- |
| `commentable` (subject) | rows come from the subject relation and only the tenant rule is applied: a subject that moved site / partition still shows its own comments |
| `commenter` / `beReplyer` (identity) | an identity has no partition of its own: the front-end flat list (`IdentityComments`) reads the page partition (`partition` prop, `allPartitions` to cross them), while the panel reads the same anchors through `CommentResource` filters |
| nothing | every comment of the current site; only the panel site tree (`CommentPage`) reads without an anchor |

Writes never look at the page or at the current site: `site` / `partition` / `team_id` are taken from the subject's own data space and tenant.

## Quick start

### 1. Make your models commentable

```php
use Illuminate\Database\Eloquent\Model;
use Wsmallnews\Comment\Models\Concerns\BeReplyer;
use Wsmallnews\Comment\Models\Concerns\Commentable;
use Wsmallnews\Comment\Models\Concerns\Commenter;

class Post extends Model
{
    use Commentable;
}
```

Physically deleting a subject force deletes its comments only when `cascade_delete.comment.{morphAlias}` is enabled in the current site plugin's frontend options (otherwise `config('sn.comment.cascade_delete')`, default `false`); soft deletes never touch them.

```php
CmsPlugin::make()->frontend(
    fn (FrontendConfig $frontend) => $frontend->options([
        'cascade_delete' => ['comment' => ['sn_post' => true]],
    ])
);
```

```php
class Member extends Model
{
    use BeReplyer;
    use Commenter;
}
```

An author must implement `Wsmallnews\Support\Contracts\HasSnIdentifiable`: its name and avatar are copied onto the comment as a snapshot. Comment counts are queried live from the rows; the optional `counter` JSON column only carries preference-maintained likes (`like_num`), so a subject without the column is commented on just the same.

### 2. Show the list

```blade
<livewire:sn-comment::components.comments
    :commentable="$post"
    :content-type="\Wsmallnews\Support\Enums\ContentType::Textarea"
    page-name="post-comments"
/>
```

### 3. Style it

The components use the styles of the support package. Add both to your [custom Filament theme](https://filamentphp.com/docs/5.x/styling/overview#creating-a-custom-theme):

```css
@import '../../../../vendor/wsmallnews/support/resources/css/index.css';
@import '../../../../vendor/wsmallnews/comment/resources/css/index.css';
```

## Writing comments

`CommentService` is the only way a comment is written. Callers own the transaction boundary; each method announces its events after the outermost commit, so a queue job, a command or an importer writes the same way a component does. The service decides nothing about who may call it: authorize first, then write.

```php
use Wsmallnews\Comment\Enums\CommentStatus;
use Wsmallnews\Comment\Facades\Comment;
use Wsmallnews\Support\Enums\ContentType;

$comment = Comment::create($post, $member, 'Hello', ContentType::Textarea, [
    'status' => CommentStatus::Unaudited,
    'images' => ['comments/hello.png'],
]);

$reply = Comment::reply($comment, $otherMember, 'Welcome', ContentType::Markdown);

Comment::changeStatus($comment, CommentStatus::Normal);

Comment::delete($comment);       // takes the replies along with it
Comment::restore($comment);      // brings back the replies that went with it
```

The same methods are on `app(CommentService::class)`.

| Method | What it does |
| --- | --- |
| `create($commentable, $commenter, $content, $contentType, $attributes = [])` | writes a top-level comment; `$attributes` is `status`, `images` and `options` |
| `reply($parent, $commenter, $content, $contentType, $attributes = [])` | writes a reply under the root comment of `$parent`, addressed to its author |
| `changeStatus($comment, $status)` | moves a comment to another status; refuses a deleted comment |
| `delete($comment)` / `restore($comment)` | deletes or restores a comment together with the replies that went with it |
| `deleteForCommentable($commentable)` | force deletes all comments of a subject (only called when the subject is physically deleted) |
| `auditUsing(?Closure $auditor)` | registers what decides the starting status of a new comment |

The service refuses what it cannot write and throws `Wsmallnews\Comment\Exceptions\CommentException`: a subject without the `Commentable` trait, an author that is not an identity, a comment that is blank (whitespace of any script counts), plain text longer than `Comment::CONTENT_MAX_LENGTH` characters, or a reply to a deleted comment.

### Where a new comment starts

A comment starts under the status the caller passes, else under `sn.comment.default_status`. A host that reviews comments registers an auditor; it sees the comment as it is about to be saved and returns the status to publish under (`null` keeps the proposal). The registration made last wins:

```php
use Wsmallnews\Comment\Enums\CommentStatus;
use Wsmallnews\Comment\Facades\Comment;
use Wsmallnews\Comment\Models\Comment;

Comment::auditUsing(function (Comment $comment, CommentStatus $proposed): CommentStatus {
    return $this->spamDetector->isSpam($comment->content) ? CommentStatus::Rejected : $proposed;
});
```

With `sn.comment.schedule_auto_audit.enabled` on, the scheduled `sn-comment:auto-audit` command publishes every comment that stayed `unaudited` longer than `delay_minutes`.

## Authorization

The package registers one `comment` permission group through `wsmallnews/support` (`PermissionManager` / `PermissionRegistry`). Panel components check these abilities:

| Ability | Used by |
| --- | --- |
| `viewAny` | resource list, `CommentPage`, comment widget |
| `view` | detail, content modal, related tree modal |
| `create` | panel comment and reply actions |
| `delete`, `deleteAny` | delete action and bulk delete |
| `audit` | status changes, single and bulk |
| `restore`, `restoreAny` | restore action and bulk restore |

`CommentPolicy` is only the `CommentResource` policy: it extends support's `PanelResourcePolicy` and adds `audit()`. It checks the active resource registration on that registration's partition and has no author bypass; `forceDelete` and `forceDeleteAny` are never allowed. Panel `CommentPage` and comment widget visibility/actions use support's `AuthorizesPanelPage`, `AuthorizesPanelWidget`, and the package's `AuthorizesCommentPanelActions` trait (`filamentComment` / `filamentReply → create`, `filamentDelete → delete`, `filamentStatus → audit`). Resource and page permissions follow each registration's partition; the widget permission always uses the widget module's `main` partition. The action components receive the host permission partition through `permissionPartition` (widget: `main`, page: page registration partition, resource tree modal: resource registration partition) and pass it down to nested comment components.

Front-end commenting and replying do not use `CommentPolicy` or Gate: the front-end components require a signed-in identity plus `canAddComment` / `canReply` and parent-comment status. Comments cannot be edited, so there is no `update` ability.

## Content safety

Render comments through `<x-sn-support::content :content-type="$comment->content_type" :content="$comment->raw_content" />`, never print the stored content itself. The component uses support's `ContentRenderer` and sanitizer by default and wraps the output for the real content type:

| Content type | Stored as | Rendered as |
| --- | --- | --- |
| `Textarea` | `sn_comments.content` | the text, escaped, with line breaks |
| `Richtext` | `sn_comment_contents.content` (HTML) | the HTML after an allow-list cleaning |
| `Markdown` | `sn_comment_contents.content` (Markdown) | the rendered Markdown after the same cleaning |

Rich text is cleaned when it is written and again when it is rendered. Cleaning and rendering live in support's shared `Wsmallnews\Support\Features\Content\ContentSanitizer` (built on `symfony/html-sanitizer`) and `ContentRenderer`; the sanitizer keeps common formatting (headings, emphasis, links, lists, quotes, code, tables, images) and removes everything else: unknown elements are unwrapped to their text, `script`, `style`, `iframe`, `svg`, `math`, `form` and the like go together with their content, attributes outside the per-element lists are dropped (event handlers and `style` included), a link whose URL would run code loses its URL, and links carry `rel="noopener noreferrer"`. Comment views pass each comment's real `content_type` and `raw_content` to `<x-sn-support::content>` (default sanitized), instead of hard-coding `Textarea`.

The author name is the comment's `commenter_name` snapshot; views fall back to the translated `Anonymous` inline when it is empty. Deleting an identity never rewrites existing comments.

## Events

### Livewire events

The components dispatch these after a write; the lists listen for them to start over from page one.

| Event | When | Payload |
| --- | --- | --- |
| `sn-comment-created` | a top-level comment was written | `commentId` |
| `sn-comment-replied-{parentId}` | a reply was written under the root comment `{parentId}` | `commentId` |
| `sn-comment-deleted-{parentId}` | a comment was deleted from the panel (`{parentId}` is `0` for a top-level comment) | `commentId` |
| `sn-comment-status-changed-{id}` | the status of comment `{id}` was changed from the panel | `commentId` |

### Domain events

Whatever path a write takes, the model observer announces it after the transaction commits:

| Event | Carries |
| --- | --- |
| `Wsmallnews\Comment\Events\CommentCreated` | `$comment` (a reply is a created comment with a parent) |
| `Wsmallnews\Comment\Events\CommentStatusChanged` | `$comment`, `$from`, `$to` |
| `Wsmallnews\Comment\Events\CommentDeleted` | `$comment` |
| `Wsmallnews\Comment\Events\CommentRestored` | `$comment` |

## Models

### Comment

`Wsmallnews\Comment\Models\Comment` (replaceable through `sn.comment.models.comment`) extends the support base model, soft deletes and records its deletion in the activity log.

- Attributes: `commentable_*`, `commenter_*` (with `commenter_name` and `commenter_avatar_url` snapshots), `parent_id`, `be_replyer_*`, `content`, `images`, `content_type`, `counter`, `status`, `options`, `site`, `partition`, `team_id`
- Relations: `commentable()`, `commenter()`, `beReplyer()`, `parent()`, `replies()` (replies of this comment, for counting, filtering and cascades), `commentContent()`
- Scopes: `normal()`, `unaudited()`, `hidden()`, `rejected()`, `visibleTo(?Model $viewer)` (every normal comment plus the viewer's own `unaudited` / `rejected` ones; `hidden` stays out)
- `counter` JSON is reserved for preference-maintained likes (`like_num`); comment counts are queried live from `replies()` instead of being stored
- `options` flags written by the package: `reply_removed_with_root` on a reply that went with its root comment, `removed_with_subject` on a comment that went with its subject

### CommentContent

`Wsmallnews\Comment\Models\CommentContent` (replaceable through `sn.comment.models.comment_content`) holds the formatted content of a rich text or Markdown comment, reached through `$comment->commentContent`.

### Traits

```php
$post->comments();                 // Commentable: MorphMany, the subject's own comments
$post->comments()->normal();       // only the published ones

$member->comments();               // Commenter: MorphMany, the comments the identity wrote

$member->beReplyerComments();      // BeReplyer: MorphMany, the replies addressed to the identity
```

## Front-end components

### Comments (subject tree and comment form)

`<livewire:sn-comment::components.comments>` shows the paged comment tree of a subject and, to a signed-in identity, the form to comment and to reply. The subject (`commentable`) is required: mounting the component without one throws `CommentException`.

| Property | Description | Default |
| --- | --- | --- |
| `commentable` | Subject the tree is anchored on (required) | `null` |
| `ids` | Restrict the list to these top-level comment ids (the detail modal passes the root of a thread) | `[]` |
| `parentId` | Parent comment id; the child list passes it | `0` |
| `canAddComment` | Whether a top-level comment may be written from this component | `true` |
| `canReply` | Whether replies may be written from this component (a thread modal sets `canAddComment=false` while keeping replies on) | `true` |
| `commentStatus` | Status a comment written here starts under | `null` (the config default) |
| `contentType` | Content type of the editor | `null` (the config default) |
| `authUser` | Acting identity; falls back to the one bound to the site | `null` |
| `contained` | Whether to wrap the list in a container | `true` |
| `pageType` | `scroll`, `paginator` or `manual` | `scroll` |
| `pageName`, `perPage` | Pagination | `page`, `10` |
| `emptyLabel`, `emptyTipLabel` | Texts of the empty state; null shows the translation | `null` |

Visibility comes from the model scope `Comment::visibleTo($viewer)`: visitors see `normal` comments; a signed-in identity additionally sees its own `unaudited` and `rejected` comments (marked with a status badge); `hidden` comments are never shown to their author. The properties handed over at mount are locked: a client cannot swap the subject, switch comments on or pick a status by itself. `canAddComment=false` / `canReply=false` are enforced when the action runs, not only by hiding the button, and replies are only accepted on a `normal` comment.

Top-level lists aggregate the reply count with `Comment::withRepliesCount()` (`withCount`, visible replies on the front end, every status in the panel) and hand it to each row as `initialRepliesCount`, so rendering a page of comments does not run one count query per row. A reply list (`parentId !== 0`) has no children and passes `0`. The front-end components carry no `partition` / `allPartitions` props: a subject tree always follows its subject.

### IdentityComments (flat list of an identity)

`<livewire:sn-comment::components.identity-comments>` shows the comments one identity is part of as a flat paged list (no hierarchy), with two tabs:

- **TA 发表的评论** (`tab = commenter`): comments the identity wrote, replies included
- **回复 TA 的评论** (`tab = beReplyer`): replies addressed to the identity

Each row shows the commenter, the replied-to identity, a status badge for the viewer's own non-normal comments, the time, the subject, a three-line content preview, images, a like button and two actions: **view content** (full content and images in a modal) and **view details** (opens the subject-anchored tree of the row's root comment in a modal; the modal can reply but has no "add comment" entry). When the subject of a row has been deleted, the detail modal degrades to the single row, read-only.

| Property | Description | Default |
| --- | --- | --- |
| `identity` | The identity the list is anchored on (required; `commenter` / `beReplyer` query uses its `Commenter` / `BeReplyer` relations) | — |
| `tab` | Active anchor: `commenter` or `beReplyer` | `commenter` |
| `partition` | Page partition the identity list reads | `null` (`main`) |
| `allPartitions` | Cross every partition of the site | `false` |
| `authUser` | Acting identity; falls back to the one bound to the site | `null` |
| `contained` | Whether to wrap the list in a container | `true` |
| `pageType`, `pageName`, `perPage` | Pagination | `scroll`, `page`, `10` |
| `emptyLabel`, `emptyTipLabel` | Texts of the empty state; null shows the translation | `null` |

### Comment (one comment)

`<livewire:sn-comment::components.comment>` shows one comment with its likes and, on demand, its replies. The reply count comes from the parent list's `initialRepliesCount` (aggregated with the viewer's visibility scope); only a standalone mount without that prop queries the count itself. The list uses it for every row; `toggleLike()` needs a signed-in identity. It also carries the reply action used by the subject tree and its modal.

## Filament

Comment ships no Filament plugin: it registers its module id (`sn-comment`) and leaves the panel wiring to the host, which declares the resource and the page itself:

```php
use Wsmallnews\Comment\Filament\Pages\Comment\CommentPage;
use Wsmallnews\Comment\Filament\Resources\Comments\CommentResource;

$panel->resources([CommentResource::class])->pages([CommentPage::class]);
```

### Widget on a record page

```php
use Wsmallnews\Comment\Filament\Pages\Comment\Widgets\Comment as CommentWidget;

protected function getFooterWidgets(): array
{
    $dataSpace = static::getDataSpace();

    return [
        CommentWidget::make([
            'site' => $dataSpace['site'],
            'moduleId' => static::getModuleId(),
            'partition' => $dataSpace['partition'],
            'canAddComment' => true,
        ]),
    ];
}
```

| Property | Description | Default |
| --- | --- | --- |
| `site`, `moduleId`, `partition` | Data context passed explicitly by the host page/resource (not used for permission scope) | current site, `null`, `main` |
| `canAddComment`, `canReply` | Whether a top-level comment or a reply may be written from the widget | `true`, `true` |
| `commentStatus`, `contentType` | Starting status and editor of the comment form | config defaults |
| `contained`, `emptyLabel`, `emptyTipLabel` | Layout and the texts of the empty state | `true`, `null` |

The widget only renders for a record: the record is the subject of its comment tree, and the widget renders nothing without one. Identity-based listing belongs to the panel resource, which filters comments by `commenter` and `beReplyer` and shows them flat.

### Panel components

`<livewire:sn-comment-fi-comment-components::comments>` and `::comment` are the panel counterparts of the front-end components. They list every status, and the single comment component carries the moderation: delete, and change the status. These actions exist nowhere else: the front-end components cannot moderate.

- The subject tree (widget and related-comments modal) and the anchorless site tree (`CommentPage`, no anchor) are both built on the panel `comments` component; `CommentPage` shows comments of the site with moderation actions and explicitly disables adding comments and replies (`canAddComment=false`, `canReply=false`).
- Without an anchor, the panel list reads the site data space (`partition` prop, `allPartitions` to cross partitions); with a subject it only applies the tenant rule.
- The related-comments modal opens the subject tree of the row's root comment with `ids=[rootId]` and `loadChildren=true`; it allows replies but has no "add comment" entry.

To customize the comment page, extend `Wsmallnews\Comment\Filament\Pages\Comment\Base` in your own namespace; the table is `CommentTable::configure($table, static::class)` of the resource.

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information about what has changed recently.

## Contributing

Please see [CONTRIBUTING](.github/CONTRIBUTING.md) for details.

## Security Vulnerabilities

Please review [our security policy](.github/SECURITY.md) on how to report security vulnerabilities.

## Credits

- [smallnews](https://github.com/Wsmallnews)
- [filament/filament](https://github.com/filamentphp/filament)
- [Wsmallnews/preference](https://github.com/wsmallnews/preference)
- [Wsmallnews/support](https://github.com/wsmallnews/support)
- [All Contributors](../../contributors)

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
