<?php

namespace DbTranslatable;

use Illuminate\Support\ServiceProvider;

class DbTranslatableServiceProvider extends ServiceProvider
{
  public function register(): void
  {
    // Fusion config
    $this->mergeConfigFrom(
      __DIR__ . '/config/db-translatable.php',
      'db-translatable'
    );

    // Liaison de la classe de support
    $this->app->singleton(\DbTranslatable\Facades\LocaleResolver::class, function ($app) {
      return new \DbTranslatable\Support\LocaleResolver();
    });
  }

  public function boot()
  {
    if ($this->app->runningInConsole()) {
      $this->commands([
        \DbTranslatable\Commands\DbTranslatableInfoCommand::class,
        \DbTranslatable\Commands\MakeTranslationMigration::class,
        \DbTranslatable\Commands\MakeTranslationModel::class,
        \DbTranslatable\Commands\MigrateTranslations::class,
      ]);

      // Publication config
      $this->publishes([
        __DIR__ . '/config/db-translatable.php' =>
        config_path('db-translatable.php'),
      ], 'db-translatable-config');
    }
  }
}
