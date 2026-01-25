<?php

namespace DbTranslatable\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Illuminate\Filesystem\Filesystem;
use DbTranslatable\Concerns\HasTranslations;
use ReflectionClass;

class MakeTranslationModel extends Command
{
  /**
   * Signature avec argument optionnel (pour le mode simple)
   * et l'option --all pour le traitement de masse.
   */
  protected $signature = 'make:translation-model
                            {model? : Nom complet ou simple du modèle existant (ex: Post)}
                            {--all : Générer les modèles de traduction pour tous les modèles ayant le trait HasTranslations}';

  protected $description = 'Créer un modèle de traduction pour un modèle translatable existant';

  protected Filesystem $files;

  public function __construct(Filesystem $files)
  {
    parent::__construct();
    $this->files = $files;
  }

  public function handle()
  {
    // Cas 1 : Traitement de tous les modèles
    if ($this->option('all')) {
      $this->processAllModels();
      return 0;
    }

    // Cas 2 : Traitement d'un modèle unique
    $input = $this->argument('model');
    if (!$input) {
      $this->error("Veuillez spécifier un modèle ou utiliser l'option --all.");
      return 1;
    }

    $modelClass = $this->resolveModelClass($input);
    if (!class_exists($modelClass)) {
      $this->error("Le modèle {$input} n'existe pas.");
      return 1;
    }

    $this->generateForModel($modelClass);
    return 0;
  }

  /**
   * Scanne le dossier Models pour trouver ceux qui utilisent HasTranslations
   */
  protected function processAllModels()
  {
    $modelFiles = $this->files->allFiles(app_path('Models'));
    $foundCount = 0;

    foreach ($modelFiles as $file) {
      $class = 'App\\Models\\' . str_replace(['/', '.php'], ['\\', ''], $file->getRelativePathname());

      if (class_exists($class)) {
        $traits = class_uses_recursive($class);
        if (in_array(HasTranslations::class, $traits)) {
          $this->info("Traitement du modèle : {$class}");
          $this->generateForModel($class);
          $foundCount++;
        }
      }
    }

    $this->info("Traitement terminé. {$foundCount} modèle(s) analysé(s).");
  }

  /**
   * Logique de génération pour un modèle spécifique
   */
  protected function generateForModel(string $modelClass)
  {
    $model = new $modelClass;

    // 1. Déterminer le nom de la classe via la méthode du Trait
    $translationClass = $model->getTranslationModelClass();
    $translationClassName = class_basename($translationClass);

    // 2. Déterminer le namespace et le chemin
    $translationNamespace = Str::beforeLast($translationClass, '\\');
    $path = app_path(str_replace(['App\\', '\\'], ['', '/'], $translationNamespace) . '/' . $translationClassName . '.php');

    // 3. Vérification de l'existence et Override
    if ($this->files->exists($path)) {
      if (!$this->confirm("Le modèle {$translationClassName} existe déjà. Voulez-vous l'écraser ?", false)) {
        $this->line("Saut de {$translationClassName}.");
        return;
      }
    }

    // 4. Calcul du nom de la table : prefix + singular(base) + suffix
    $baseTable = $model->getTable();
    $prefix = config('db-translatable.tables.prefix', '');
    $suffix = config('db-translatable.tables.suffix', '_translations');

    // Utilisation de Str::singular sur la table de base avant d'appliquer le suffixe
    $tableName = $prefix . Str::singular($baseTable) . $suffix;

    // 5. Préparation du contenu
    $fields = implode("', '", $model->getTranslatableAttributes());

    $stub = $this->getStub($translationNamespace, $translationClassName, $tableName, $fields);

    // Créer le dossier si inexistant
    $this->files->ensureDirectoryExists(dirname($path));
    $this->files->put($path, $stub);

    $this->info("Modèle créé : {$translationClass} (Table: {$tableName})");
  }

  protected function getStub($namespace, $className, $tableName, $fields): string
  {
    return <<<EOT
<?php

namespace {$namespace};

use Illuminate\Database\Eloquent\Model;

class {$className} extends Model
{
    public \$timestamps = false;

    /**
     * Nom de la table de traduction.
     */
    protected \$table = '{$tableName}';

    /**
     * Attributs assignables en masse.
     */
    protected \$fillable = [
        'locale',
        '{$fields}'
    ];
}
EOT;
  }

  protected function resolveModelClass(string $input): string
  {
    if (class_exists($input)) return $input;
    $candidate = "App\\Models\\{$input}";
    return class_exists($candidate) ? $candidate : $input;
  }
}
