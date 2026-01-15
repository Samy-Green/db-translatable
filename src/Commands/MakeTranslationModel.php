<?php

namespace DbTranslatable\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\App;

/**
 * @internal
 */
class MakeTranslationModel extends Command
{
  protected $signature = 'make:translation-model
                            {model : Nom complet ou simple du modèle existant (ex: Post ou App\Models\Post)}';

  protected $description = 'Créer un modèle de traduction pour un modèle translatable existant';

  protected Filesystem $files;

  public function __construct(Filesystem $files)
  {
    parent::__construct();
    $this->files = $files;
  }

  public function handle()
  {
    $input = $this->argument('model');

    // Supporter le nom simple ou complet
    $modelClass = $this->resolveModelClass($input);

    if (!class_exists($modelClass)) {
      $this->error("Le modèle {$input} n'existe pas.");
      return 1;
    }

    $model = new $modelClass;

    if (!method_exists($model, 'getTranslatableAttributes') || empty($model->getTranslatableAttributes())) {
      $this->warn("Le modèle {$modelClass} n'a pas de propriété \$translatable.");
      return 0;
    }

    // Déterminer le nom du modèle de traduction
    $translationClass = property_exists($model, 'translationModel')
      ? $model->translationModel
      : $modelClass . 'Translation';

    $translationClassName = class_basename($translationClass);

    // Namespace par défaut
    $translationNamespace = implode('\\', array_slice(explode('\\', $translationClass), 0, -1));
    $translationNamespace = $translationNamespace ?: 'App\\Models';

    // Chemin physique du fichier
    $path = app_path('Models/' . $translationClassName . '.php');

    if ($this->files->exists($path)) {
      $this->warn("Le fichier {$path} existe déjà !");
      return 0;
    }

    // Déterminer le nom de la table avec préfixe/suffixe
    $baseTable = $model->getTable();
    $prefix = config('db-translatable.tables.prefix', '');
    $suffix = config('db-translatable.tables.suffix', '_translations');
    $tableName = $prefix . $baseTable . $suffix;

    // Créer le contenu du modèle
    $fields = implode("', '", $model->getTranslatableAttributes());

    $stub = <<<EOT
<?php

namespace {$translationNamespace};

use Illuminate\Database\Eloquent\Model;
//use Illuminate\Database\Eloquent\SoftDeletes;

class {$translationClassName} extends Model
{
    //use SoftDeletes;

    public \$timestamps = false;

    // Nom de la table avec préfixe/suffixe
    protected \$table = '{$tableName}';

    protected \$fillable = [
        'locale',
        '{$fields}'
    ];
}
EOT;

    // Écrire le fichier
    $this->files->put($path, $stub);

    $this->info("Le modèle {$translationClassName} a été créé avec succès dans {$path}");
    return 0;
  }

  /**
   * Résout le nom complet d'un modèle à partir d'un simple nom.
   */
  protected function resolveModelClass(string $input): string
  {
    // Si le namespace complet est fourni
    if (class_exists($input)) {
      return $input;
    }

    // Sinon, chercher dans App\Models
    $candidate = "App\\Models\\{$input}";
    if (class_exists($candidate)) {
      return $candidate;
    }

    // On peut ajouter d'autres namespaces si nécessaire
    return $input; // fallback
  }
}
