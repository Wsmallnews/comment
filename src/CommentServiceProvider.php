<?php

namespace Wsmallnews\Comment;

use Filament\Support\Assets\AlpineComponent;
use Filament\Support\Assets\Asset;
use Filament\Support\Assets\Css;
use Filament\Support\Assets\Js;
use Filament\Support\Facades\FilamentAsset;
use Filament\Support\Facades\FilamentIcon;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;
use Wsmallnews\Comment\Commands\AutoAuditCommentsCommand;
use Wsmallnews\Comment\Commands\CommentInstallCommand;
use Wsmallnews\Comment\Observers\CommentObserver;
use Wsmallnews\Comment\Policies\CommentPolicy;
use Wsmallnews\Comment\Services\CommentService;
use Wsmallnews\Comment\Support\Utils;
use Wsmallnews\Support\Concerns\RegistersSnConfig;
use Wsmallnews\Support\Features\Modules\Module;
use Wsmallnews\Support\Features\Modules\ModuleRegistry;
use Wsmallnews\Support\Features\Permission\PermissionGroup;
use Wsmallnews\Support\Features\Permission\PermissionRegistry;
use Wsmallnews\Support\Helpers\ScheduleHelper;

class CommentServiceProvider extends PackageServiceProvider
{
    use RegistersSnConfig;

    public static string $name = 'sn-comment';

    public static string $viewNamespace = 'sn-comment';

    public function configurePackage(Package $package): void
    {
        $package->name(static::$name)
            ->hasCommands($this->getCommands())
            ->hasMigrations($this->getMigrations())
            ->hasTranslations()
            ->hasViews(static::$viewNamespace);
    }

    public function packageRegistered(): void
    {
        $this->registerSnConfig();

        $this->app->singleton(CommentService::class);

        // 模块身份登记（ModuleRegistry 单一事实源：类反查/存在性校验/插件实例）
        ModuleRegistry::register(new Module(
            id: static::$name,
            namespace: 'Wsmallnews\\Comment',
            plugin: null,
        ));
    }

    public function packageBooted(): void
    {
        // 注册模型别名
        Relation::enforceMorphMap([
            'sn-comment' => Utils::getCommentModel(),
        ]);

        $registry = $this->app->make(PermissionRegistry::class);

        $registry->register(new PermissionGroup(
            module: static::$name,
            key: 'comment',
            label: fn (): string => __('sn-comment::comment.permissions.group'),
            abilities: [
                'viewAny' => fn (): string => __('sn-comment::comment.permissions.abilities.view_any'),
                'view' => fn (): string => __('sn-comment::comment.permissions.abilities.view'),
                'create' => fn (): string => __('sn-comment::comment.permissions.abilities.create'),
                'delete' => fn (): string => __('sn-comment::comment.permissions.abilities.delete'),
                'deleteAny' => fn (): string => __('sn-comment::comment.permissions.abilities.delete_any'),
                'audit' => fn (): string => __('sn-comment::comment.permissions.abilities.audit'),
                'restore' => fn (): string => __('sn-comment::comment.permissions.abilities.restore'),
                'restoreAny' => fn (): string => __('sn-comment::comment.permissions.abilities.restore_any'),
            ],
        ));

        // Every write announces itself, whatever path it took.
        Utils::getCommentModel()::observe(CommentObserver::class);

        // A host with finer rules registers its own policy for the comment model.
        Gate::policy(Utils::getCommentModel(), CommentPolicy::class);

        // Asset Registration
        FilamentAsset::register(
            $this->getAssets(),
            $this->getAssetPackageName()
        );

        FilamentAsset::registerScriptData(
            $this->getScriptData(),
            $this->getAssetPackageName()
        );

        // Icon Registration
        FilamentIcon::register($this->getIcons());

        // Handle Stubs
        if (app()->runningInConsole()) {
            foreach (app(Filesystem::class)->files(__DIR__ . '/../stubs/') as $file) {
                $this->publishes([
                    $file->getRealPath() => base_path("stubs/comment/{$file->getFilename()}"),
                ], 'comment-stubs');
            }
        }

        // 注册 livewire 命名空间（自动发现 src/Livewire/ 下的组件）
        Livewire::addNamespace(
            namespace: 'sn-comment',
            classNamespace: 'Wsmallnews\\Comment\\Livewire'
        );
        // 注册 Filament 命名空间下 comment 组件（自动发现 src/Filament/Pages/comment/Components/ 下的组件）
        Livewire::addNamespace(
            namespace: 'sn-comment-fi-comment-components',
            classNamespace: 'Wsmallnews\\Comment\\Filament\\Pages\\Comment\\Components'
        );

        // 自动审核定时任务（需在配置中开启）
        $auditConfig = Utils::getConfig('schedule_auto_audit');
        if (is_array($auditConfig) && ($auditConfig['enabled'] ?? false)) {
            $this->callAfterResolving(Schedule::class, function (Schedule $schedule) use ($auditConfig) {
                $task = $schedule->command('sn-comment:auto-audit');
                ScheduleHelper::configure($task, $auditConfig);
            });
        }
    }

    protected function getAssetPackageName(): ?string
    {
        return 'wsmallnews/comment';
    }

    /**
     * @return array<Asset>
     */
    protected function getAssets(): array
    {
        return [
            // AlpineComponent::make('comment', __DIR__ . '/../resources/dist/components/comment.js'),
            // Css::make('comment-styles', __DIR__ . '/../resources/dist/comment.css'),
            // Js::make('comment-scripts', __DIR__ . '/../resources/dist/comment.js'),
        ];
    }

    /**
     * @return array<class-string>
     */
    protected function getCommands(): array
    {
        return [
            AutoAuditCommentsCommand::class,
            CommentInstallCommand::class,
        ];
    }

    /**
     * @return array<string>
     */
    protected function getIcons(): array
    {
        return [];
    }

    /**
     * @return array<string>
     */
    protected function getRoutes(): array
    {
        return [];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getScriptData(): array
    {
        return [];
    }

    /**
     * @return array<string>
     */
    protected function getMigrations(): array
    {
        return [
            'create_sn_comments_table',
            'create_sn_comment_contents_table',
        ];
    }
}
