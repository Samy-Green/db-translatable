<?php

namespace DbTranslatable\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Filesystem\Filesystem;
use DbTranslatable\Concerns\HasTranslations;
use Symfony\Component\Finder\Finder;

class MigrateTranslations extends Command
{
    protected $signature = 'translations:migrate 
                            {model? : Le nom du modèle ou FQCN (ex: Article)}
                            {--locale= : Locale cible pour les données existantes (défaut: config app)}
                            {--all : Migrer tous les modèles utilisant le trait HasTranslations}
                            {--force : Forcer la migration sans confirmation}';

    protected $description = 'Migre les données originales vers les tables de traductions respectives';

    protected Filesystem $files;
    private string $locale;

    public function __construct(Filesystem $files)
    {
        parent::__construct();
        $this->files = $files;
    }

    public function handle()
    {
        $this->locale = $this->option('locale') ?: config('app.locale');

        if ($this->option('all')) {
            return $this->processAllModels();
        }

        $modelName = $this->argument('model');
        if (!$modelName) {
            $this->error("Veuillez spécifier un modèle ou utiliser l'option --all.");
            return 1;
        }

        $modelClass = $this->resolveModelClass($modelName);
        if (!class_exists($modelClass)) {
            $this->error("Le modèle [{$modelClass}] n'existe pas !");
            return 1;
        }

        return $this->migrateModel($modelClass) ? 0 : 1;
    }

    /**
     * Scanne récursivement App/Models pour trouver les classes utilisant le trait.
     */
    protected function processAllModels(): int
    {
        $path = app_path('Models');
        if (!$this->files->isDirectory($path)) {
            $this->error("Le dossier [{$path}] n'existe pas.");
            return 1;
        }

        // Utilisation de Symfony Finder pour la récursivité et les fichiers .php
        $finder = new Finder();
        $finder->files()->in($path)->name('*.php');

        $count = 0;
        foreach ($finder as $file) {
            // Reconstitution du namespace à partir du chemin du fichier
            $relativePath = $file->getRelativePathname();
            $class = 'App\\Models\\' . str_replace(['/', '.php'], ['\\', ''], $relativePath);

            if (class_exists($class)) {
                $traits = class_uses_recursive($class);
                if (in_array(HasTranslations::class, $traits)) {
                    $this->info("--- Analyse : {$class} ---");
                    if ($this->migrateModel($class)) {
                        $count++;
                    }
                    $this->newLine();
                }
            }
        }

        $this->info("Migration globale terminée. {$count} modèle(s) traité(s).");
        return 0;
    }

    /**
     * Migre les données d'un modèle spécifique.
     */
    private function migrateModel(string $modelClass): bool
    {
        try {
            /** @var \Illuminate\Database\Eloquent\Model|HasTranslations $instance */
            $instance = new $modelClass;

            // Récupération dynamique via ton trait
            $translationModelClass = $instance->getTranslationModelClass();
            if (!class_exists($translationModelClass)) {
                $this->error("Le modèle de traduction [{$translationModelClass}] est introuvable. Créez-le d'abord.");
                return false;
            }

            $translationInstance = new $translationModelClass;
            $translationTable = $translationInstance->getTable();

            $parentTable = $instance->getTable();
            $foreignKey = $instance->getTranslationForeignKey();
            $localeColumn = config('db-translatable.tables.locale_column', 'locale');
            $translatableFields = $instance->getTranslatableAttributes();

            if (empty($translatableFields)) {
                $this->warn("Aucun champ traduisible (§translatable) pour " . class_basename($modelClass));
                return false;
            }

            // Vérification DB
            if (!DB::getSchemaBuilder()->hasTable($translationTable)) {
                $this->error("Table de traduction [{$translationTable}] absente de la base de données.");
                return false;
            }

            $total = $modelClass::count();
            if ($total === 0) {
                $this->line("Table [{$parentTable}] vide. Rien à faire.");
                return false;
            }

            if (!$this->option('force') && !$this->confirm("Migrer {$total} lignes de [{$parentTable}] vers [{$translationTable}] ?", true)) {
                return false;
            }

            // Migration par morceaux (Chunks) pour la performance
            $bar = $this->output->createProgressBar($total);
            $bar->start();

            $modelClass::chunk(200, function ($records) use ($bar, $translationTable, $foreignKey, $localeColumn, $translatableFields) {
                foreach ($records as $record) {
                    $data = [
                        $foreignKey => $record->getKey(),
                        $localeColumn => $this->locale,
                    ];

                    foreach ($translatableFields as $field) {
                        // Crucial : getRawOriginal pour lire la valeur AVANT l'interception du trait
                        $value = $record->getRawOriginal($field);
                        if ($value !== null) {
                            $data[$field] = $value;
                        }
                    }

                    // On utilise updateOrInsert pour éviter les doublons si relancé
                    DB::table($translationTable)->updateOrInsert(
                        [$foreignKey => $record->getKey(), $localeColumn => $this->locale],
                        $data
                    );

                    $bar->advance();
                }
            });

            $bar->finish();
            $this->newLine();
            $this->info("✓ Migration terminée pour " . class_basename($modelClass));
            return true;
        } catch (\Exception $e) {
            $this->error("Erreur sur {$modelClass} : " . $e->getMessage());
            return false;
        }
    }

    protected function resolveModelClass(string $input): string
    {
        if (class_exists($input)) return $input;
        $candidate = "App\\Models\\{$input}";
        return class_exists($candidate) ? $candidate : $input;
    }
}
