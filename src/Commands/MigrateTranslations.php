<?php

namespace DbTranslatable\Commands;

use DbTranslatable\Commands\Concerns\ResolvesTranslatableModels;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Throwable;

/**
 * Copie les valeurs existantes des colonnes traduisibles de la table
 * principale vers la table de traductions, pour une locale donnée.
 */
class MigrateTranslations extends Command
{
    use ResolvesTranslatableModels;

    protected $signature = 'translations:migrate
        {model? : Le nom du modèle ou FQCN (ex: Article)}
        {--locale= : Locale cible pour les données existantes (défaut : locale par défaut du package)}
        {--all : Migrer tous les modèles utilisant le trait HasTranslations}
        {--chunk=500 : Nombre de lignes traitées par lot}
        {--force : Forcer la migration sans confirmation}';

    protected $description = 'Migre les données originales vers les tables de traductions respectives';

    public function handle(): int
    {
        $locale = (string) ($this->option('locale') ?: config('db-translatable.locale.default') ?: config('app.locale'));

        if ($this->option('all')) {
            $count = 0;

            foreach ($this->discoverTranslatableModels() as $class) {
                $this->info("--- Analyse : {$class} ---");
                $count += $this->migrateModel($class, $locale) ? 1 : 0;
                $this->newLine();
            }

            $this->info("Migration globale terminée. {$count} modèle(s) traité(s).");

            return self::SUCCESS;
        }

        $input = $this->argument('model');

        if (! $input) {
            $this->error("Veuillez spécifier un modèle ou utiliser l'option --all.");

            return self::FAILURE;
        }

        $modelClass = $this->resolveModelClass($input);

        if (! $this->isTranslatableModel($modelClass)) {
            $this->error("Le modèle [{$modelClass}] n'existe pas ou n'utilise pas le trait HasTranslations.");

            return self::FAILURE;
        }

        return $this->migrateModel($modelClass, $locale) ? self::SUCCESS : self::FAILURE;
    }

    /**
     * Migre les données d'un modèle.
     */
    protected function migrateModel(string $modelClass, string $locale): bool
    {
        try {
            /** @var Model&\DbTranslatable\Concerns\HasTranslations $instance */
            $instance = new $modelClass;

            $translationModelClass = $instance->getTranslationModelClass();

            if (! class_exists($translationModelClass)) {
                $this->error("Le modèle de traduction [{$translationModelClass}] est introuvable. Créez-le d'abord.");

                return false;
            }

            /** @var Model $translationModel */
            $translationModel = new $translationModelClass;
            $translationTable = $translationModel->getTable();
            $connection = $translationModel->getConnection();

            $fields = $instance->getTranslatableAttributes();

            if ($fields === []) {
                $this->warn('Aucun champ traduisible ($translatable) pour '.class_basename($modelClass).'.');

                return false;
            }

            if (! $connection->getSchemaBuilder()->hasTable($translationTable)) {
                $this->error("Table de traduction [{$translationTable}] absente de la base de données.");

                return false;
            }

            // Toutes les lignes, y compris celles masquées par des scopes globaux (SoftDeletes...)
            $query = $modelClass::query()->withoutGlobalScopes();
            $total = (clone $query)->count();

            if ($total === 0) {
                $this->line("Table [{$instance->getTable()}] vide. Rien à faire.");

                return false;
            }

            if (! $this->option('force') && ! $this->confirm("Migrer {$total} ligne(s) de [{$instance->getTable()}] vers [{$translationTable}] ?", true)) {
                return false;
            }

            $foreignKey = $instance->getTranslationForeignKey();
            $localeColumn = $instance->getLocaleColumn();
            $chunk = max(1, (int) $this->option('chunk'));

            $bar = $this->output->createProgressBar($total);
            $bar->start();

            $query->chunkById($chunk, function ($records) use ($bar, $connection, $translationTable, $foreignKey, $localeColumn, $fields, $locale) {
                foreach ($records as $record) {
                    $data = [];

                    foreach ($fields as $field) {
                        // Valeur brute de la table principale (avant interception du trait)
                        $value = $record->getRawOriginal($field);

                        if ($value !== null) {
                            $data[$field] = $value;
                        }
                    }

                    // updateOrInsert : relancer la commande ne crée pas de doublon
                    $connection->table($translationTable)->updateOrInsert(
                        [$foreignKey => $record->getKey(), $localeColumn => $locale],
                        $data
                    );

                    $bar->advance();
                }
            }, $instance->getKeyName());

            $bar->finish();
            $this->newLine();
            $this->info('Migration terminée pour '.class_basename($modelClass).'.');

            return true;
        } catch (Throwable $e) {
            $this->error("Erreur sur {$modelClass} : ".$e->getMessage());

            return false;
        }
    }
}
