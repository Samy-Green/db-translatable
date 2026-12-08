<?php

namespace DbTranslatable;

use DbTranslatable\Commands\DbTranslatableInfoCommand;
use DbTranslatable\Commands\MakeTranslationMigration;
use DbTranslatable\Commands\MakeTranslationModel;
use DbTranslatable\Commands\MigrateTranslations;
use DbTranslatable\Support\LocaleResolver;
use DbTranslatable\Support\TranslationCache;
use Illuminate\Support\ServiceProvider;

class DbTranslatableServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/config/db-translatable.php', 'db-translatable');

        // Une seule instance partagée par la façade, le helper et le trait
        $this->app->singleton(LocaleResolver::class);
        $this->app->alias(LocaleResolver::class, 'db-translatable.locale');

        $this->app->singleton(TranslationCache::class);
    }

    public function boot(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->commands([
            DbTranslatableInfoCommand::class,
            MakeTranslationMigration::class,
            MakeTranslationModel::class,
            MigrateTranslations::class,
        ]);

        $this->publishes([
            __DIR__.'/config/db-translatable.php' => config_path('db-translatable.php'),
        ], 'db-translatable-config');
    }
}
