<?php

namespace DbTranslatable\Commands;

use Illuminate\Console\Command;

/**
 * Affiche la configuration active du package.
 */
class DbTranslatableInfoCommand extends Command
{
    protected $signature = 'db-translatable:info';

    protected $description = 'Affiche la configuration active du package DbTranslatable';

    public function handle(): int
    {
        $this->info('--- Configuration DbTranslatable ---');

        $config = config('db-translatable');
        $enabled = fn (mixed $value) => $value ? 'Activé' : 'Désactivé';
        $list = fn (mixed $value) => empty($value) ? '—' : implode(', ', (array) $value);

        $useFallback = data_get($config, 'locale.use_fallback');
        if (is_array($useFallback)) {
            $useFallback = collect($useFallback)->map(fn ($v, $mode) => "{$mode}: ".($v ? 'oui' : 'non'))->implode(', ');
        } else {
            $useFallback = $enabled($useFallback);
        }

        $this->table(['Option', 'Valeur'], [
            ['Locale par défaut', config('app.locale')],
            ['Fallback locale', config('app.fallback_locale')],
            ['Driver de locale', data_get($config, 'locale.driver', 'static')],
            ['Locale courante', rescue(fn () => db_translatable()->current(), '—', false)],
            ['Replis (package)', $list(data_get($config, 'locale.fallback'))],
            ['Replis activés', $useFallback],
            ['Locales autorisées', $list(data_get($config, 'locale.allowed'))],
            ['Mode strict', $enabled(data_get($config, 'locale.strict'))],
            ['Colonne Locale', data_get($config, 'tables.locale_column', 'locale')],
            ['Autoload', $enabled(data_get($config, 'eloquent.autoload'))],
            ['Sérialisation', $enabled(data_get($config, 'eloquent.serialize_translations', true))],
            ['Cache', $enabled(data_get($config, 'cache.enabled'))],
        ]);

        return self::SUCCESS;
    }
}
