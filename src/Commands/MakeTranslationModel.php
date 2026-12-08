<?php

namespace DbTranslatable\Commands;

use DbTranslatable\Commands\Concerns\ResolvesTranslatableModels;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;

/**
 * Génère la classe du modèle de traduction d'un modèle translatable.
 */
class MakeTranslationModel extends Command
{
    use ResolvesTranslatableModels;

    protected $signature = 'make:translation-model
        {model? : Nom complet ou simple du modèle existant (ex: Post)}
        {--all : Générer les modèles de traduction pour tous les modèles ayant le trait HasTranslations}
        {--force : Écraser le modèle de traduction s\'il existe déjà}';

    protected $description = 'Créer le modèle de traduction d\'un modèle translatable existant';

    public function __construct(protected Filesystem $files)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        if ($this->option('all')) {
            $count = 0;

            foreach ($this->discoverTranslatableModels() as $class) {
                $this->line("Traitement du modèle : {$class}");
                $count += $this->generateForModel($class) ? 1 : 0;
            }

            $this->info("Traitement terminé. {$count} modèle(s) généré(s).");

            return self::SUCCESS;
        }

        $input = $this->argument('model');

        if (! $input) {
            $this->error("Veuillez spécifier un modèle ou utiliser l'option --all.");

            return self::FAILURE;
        }

        $modelClass = $this->resolveModelClass($input);

        if (! $this->isTranslatableModel($modelClass)) {
            $this->error("Le modèle {$input} n'existe pas ou n'utilise pas le trait HasTranslations.");

            return self::FAILURE;
        }

        return $this->generateForModel($modelClass) ? self::SUCCESS : self::FAILURE;
    }

    /**
     * Génère le modèle de traduction pour un modèle donné.
     */
    protected function generateForModel(string $modelClass): bool
    {
        /** @var \Illuminate\Database\Eloquent\Model&\DbTranslatable\Concerns\HasTranslations $model */
        $model = new $modelClass;

        $translationClass = $model->getTranslationModelClass();
        $className = class_basename($translationClass);
        $namespace = Str::beforeLast($translationClass, '\\');
        $path = $this->pathForClass($translationClass);

        if ($this->files->exists($path) && ! $this->option('force')) {
            if (! $this->confirm("Le modèle {$className} existe déjà. Voulez-vous l'écraser ?", false)) {
                $this->line("Saut de {$className}.");

                return false;
            }
        }

        $table = $this->translationTableFor($model);

        $fillable = collect([$model->getLocaleColumn(), ...$model->getTranslatableAttributes()])
            ->unique()
            ->map(fn (string $field) => "        '{$field}',")
            ->implode("\n");

        $this->files->ensureDirectoryExists(dirname($path));
        $this->files->put($path, $this->buildModel($namespace, $className, $table, $fillable));

        $this->info("Modèle créé : {$translationClass} (table : {$table})");

        return true;
    }

    /**
     * Chemin du fichier d'une classe de l'application (PSR-4 sur app/).
     */
    protected function pathForClass(string $class): string
    {
        $relative = Str::after($class, $this->applicationNamespace());

        return app_path(str_replace('\\', '/', $relative).'.php');
    }

    protected function buildModel(string $namespace, string $className, string $table, string $fillable): string
    {
        return <<<PHP
<?php

namespace {$namespace};

use Illuminate\Database\Eloquent\Model;

class {$className} extends Model
{
    public \$timestamps = false;

    /**
     * Nom de la table de traduction.
     */
    protected \$table = '{$table}';

    /**
     * Attributs assignables en masse.
     */
    protected \$fillable = [
{$fillable}
    ];
}

PHP;
    }
}
