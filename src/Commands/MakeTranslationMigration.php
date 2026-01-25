<?php

namespace DbTranslatable\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Model;
use DbTranslatable\Concerns\HasTranslations;

/**
 * @internal
 */
class MakeTranslationMigration extends Command
{
  protected $signature = 'make:translation-migration
        {model? : Nom simple ou FQCN du modèle translatable}
        {--all : Générer les migrations pour tous les modèles ayant le trait HasTranslations}';

  protected $description = 'Créer la migration de table de traductions avec foreign key cascade';

  protected Filesystem $files;

  public function __construct(Filesystem $files)
  {
    parent::__construct();
    $this->files = $files;
  }

  public function handle(): int
  {
    // Cas 1 : Traitement de tous les modèles
    if ($this->option('all')) {
      $this->processAllModels();
      return self::SUCCESS;
    }

    // Cas 2 : Traitement d'un modèle unique
    $input = $this->argument('model');
    if (!$input) {
      $this->error("Veuillez spécifier un modèle ou utiliser l'option --all.");
      return self::FAILURE;
    }

    $modelClass = $this->resolveModelClass($input);
    if (!class_exists($modelClass)) {
      $this->error("Le modèle {$modelClass} n'existe pas.");
      return self::FAILURE;
    }

    return $this->generateForModel($modelClass) ? self::SUCCESS : self::FAILURE;
  }

  /**
   * Scanne le dossier Models pour trouver ceux qui utilisent HasTranslations.
   */
  protected function processAllModels(): void
  {
    $modelFiles = $this->files->allFiles(app_path('Models'));
    $foundCount = 0;

    foreach ($modelFiles as $file) {
      $class = 'App\\Models\\' . str_replace(['/', '.php'], ['\\', ''], $file->getRelativePathname());

      if (class_exists($class)) {
        $traits = class_uses_recursive($class);
        if (in_array(HasTranslations::class, $traits)) {
          if ($this->generateForModel($class)) {
            $foundCount++;
          }
        }
      }
    }

    $this->info("Traitement terminé. {$foundCount} migration(s) générée(s).");
  }

  /**
   * Logique de génération pour un modèle spécifique.
   */
  protected function generateForModel(string $modelClass): bool
  {
    /** @var Model|HasTranslations $model */
    $model = new $modelClass;

    if (!method_exists($model, 'getTranslatableAttributes') || empty($model->getTranslatableAttributes())) {
      $this->warn("Le modèle {$modelClass} n'a pas de propriété \$translatable ou elle est vide.");
      return false;
    }

    // Détermination du nom de la table : prefix + singular(base) + suffix
    $baseTable = $model->getTable();
    $prefix = config('db-translatable.tables.prefix', '');
    $suffix = config('db-translatable.tables.suffix', '_translations');
    $table = $prefix . Str::singular($baseTable) . $suffix;

    // Vérifier si une migration pour cette table existe déjà
    if ($this->migrationExists($table)) {
      if (!$this->confirm("Une migration pour la table [{$table}] semble déjà exister. En créer une nouvelle ?", false)) {
        return false;
      }
    }

    $foreignKey = config('db-translatable.tables.foreign_key') ?? $model->getForeignKey();
    $localeColumn = config('db-translatable.tables.locale_column', 'locale');

    // Détection du type de clé primaire du parent
    $keyType = $model->getKeyType();
    $isIncrementing = $model->getIncrementing();

    $fkDefinition = "\$table->foreignId('{$foreignKey}')";
    if ($keyType === 'string') {
      $fkDefinition = "\$table->foreignUuid('{$foreignKey}')";
    } elseif (!$isIncrementing && $keyType === 'int') {
      $fkDefinition = "\$table->unsignedBigInteger('{$foreignKey}')";
    }

    $timestamp = date('Y_m_d_His');
    $fileName = "{$timestamp}_create_{$table}_table.php";
    $path = database_path("migrations/{$fileName}");

    $columns = $this->buildColumns($model->getTranslatableAttributes());

    $stub = $this->getStub($table, $baseTable, $fkDefinition, $foreignKey, $localeColumn, $columns, $keyType);

    if (!$this->files->isDirectory(database_path('migrations'))) {
      $this->files->makeDirectory(database_path('migrations'), 0755, true);
    }

    $this->files->put($path, $stub);
    $this->info("Migration créée : {$fileName}");

    // On attend 1s pour éviter les collisions de timestamp en mode --all
    if ($this->option('all')) {
      sleep(1);
    }

    return true;
  }

  protected function getStub($table, $baseTable, $fkDefinition, $foreignKey, $localeColumn, $columns, $keyType): string
  {
    return <<<PHP
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('{$table}', function (Blueprint \$table) {
            \$table->id();

            // Clé étrangère adaptée au type du parent ({$keyType})
            {$fkDefinition}
                ->constrained('{$baseTable}')
                ->onUpdate('cascade')
                ->onDelete('cascade');

            \$table->string('{$localeColumn}', 10)->index();

{$columns}

            \$table->unique(['{$foreignKey}', '{$localeColumn}'], '{$table}_unique_locale');
            \$table->softDeletes(); 
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('{$table}');
    }
};
PHP;
  }

  protected function buildColumns(array $fields): string
  {
    return collect($fields)->map(function ($field) {
      $field = Str::snake($field);

      if (Str::endsWith($field, ['_at', 'date', 'time'])) {
        return "            \$table->timestamp('{$field}')->nullable();";
      }
      if (Str::startsWith($field, ['is_', 'has_', 'visible'])) {
        return "            \$table->boolean('{$field}')->default(false);";
      }
      if (Str::endsWith($field, ['_nb', '_count', 'price', 'amount'])) {
        return "            \$table->integer('{$field}')->nullable();";
      }
      if (Str::endsWith($field, ['path', 'file', 'url', 'image', 'photo', 'value'])) {
        return "            \$table->string('{$field}')->nullable();";
      }
      if (Str::endsWith($field, ['title', 'name', 'slug'])) {
        return "            \$table->string('{$field}');";
      }

      return "            \$table->text('{$field}')->nullable();";
    })->implode("\n");
  }

  protected function migrationExists(string $table): bool
  {
    $files = $this->files->files(database_path('migrations'));
    foreach ($files as $file) {
      if (str_contains($file->getFilename(), "create_{$table}_table")) {
        return true;
      }
    }
    return false;
  }

  protected function resolveModelClass(string $input): string
  {
    if (class_exists($input)) return $input;
    $candidate = "App\\Models\\{$input}";
    return class_exists($candidate) ? $candidate : $input;
  }
}
