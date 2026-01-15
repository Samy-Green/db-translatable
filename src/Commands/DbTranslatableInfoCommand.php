<?php

namespace DbTranslatable\Commands;

use Illuminate\Console\Command;

/**
 * @internal
 */
class DbTranslatableInfoCommand extends Command
{
  protected $signature = 'db-translatable:info';

  protected $description = 'Affiche la configuration active du package DbTranslatable';

  public function handle(): int
  {
    $this->info('--- Configuration DbTranslatable ---');

    $config = [
      ['Option', 'Valeur'],
      ['Locale par défaut', config('app.locale')],
      ['Fallback locale', config('app.fallback_locale')],
      ['Colonne Locale', config('db-translatable.tables.locale_column', 'locale')],
      ['Autoload', config('db-translatable.eloquent.autoload') ? 'Activé' : 'Désactivé'],
      ['Cache', config('db-translatable.cache.enabled') ? 'Activé' : 'Désactivé'],
    ];

    $this->table($config[0], array_slice($config, 1));

    return self::SUCCESS;
  }
}
