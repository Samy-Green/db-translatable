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
  }

  public function boot()
  {
    if ($this->app->runningInConsole()) {
      $this->commands([
        \DbTranslatable\Commands\DbTranslatableInfoCommand::class,
        \DbTranslatable\Commands\MakeTranslationMigration::class,
        \DbTranslatable\Commands\MakeTranslationModel::class,
      ]);

      // Publication config
      $this->publishes([
        __DIR__ . '/config/db-translatable.php' =>
        config_path('db-translatable.php'),
      ], 'db-translatable-config');
    }
  }
}
