<?php


namespace DbTranslatable\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Model;

/**
 * @internal
 */
class MakeTranslationMigration extends Command
{
  protected $signature = 'make:translation-migration
        {model : Nom simple ou FQCN du modèle translatable}';

  protected $description = 'Créer la migration de table de traductions avec foreign key cascade';

  protected Filesystem $files;

  public function __construct(Filesystem $files)
  {
    parent::__construct();
    $this->files = $files;
  }

  public function handle(): int
  {
    $modelClass = $this->resolveModelClass($this->argument('model'));

    if (!class_exists($modelClass)) {
      $this->error("Le modèle {$modelClass} n'existe pas.");
      return self::FAILURE;
    }

    /** @var Model $model */
    $model = new $modelClass;

    if (!method_exists($model, 'getTranslatableAttributes') || empty($model->getTranslatableAttributes())) {
      $this->error("Le modèle {$modelClass} n'a pas de propriété \$translatable.");
      return self::FAILURE;
    }

    $baseTable = $model->getTable();
    $suffix = config('db-translatable.tables.suffix', '_translations');
    $table = Str::snake($baseTable . $suffix);

    $foreignKey = config('db-translatable.tables.foreign_key') ?? $model->getForeignKey();
    $localeColumn = config('db-translatable.tables.locale_column', 'locale');

    // --- LOGIQUE DE DÉTECTION DU TYPE DE CLÉ ---
    // Par défaut Laravel utilise 'int' pour BigInt et 'string' pour UUID/ULID
    $keyType = $model->getKeyType();
    $isIncrementing = $model->getIncrementing();

    $fkDefinition = "\$table->foreignId('{$foreignKey}')";

    if ($keyType === 'string') {
      // Si c'est un UUID ou ULID
      $fkDefinition = "\$table->foreignUuid('{$foreignKey}')";
    } elseif (!$isIncrementing && $keyType === 'int') {
      // Cas rare : ID entier mais pas auto-incrémenté (souvent BigInt quand même)
      $fkDefinition = "\$table->unsignedBigInteger('{$foreignKey}')";
    }
    // ------------------------------------------

    $timestamp = date('Y_m_d_His');
    $fileName = "{$timestamp}_create_{$table}_table.php";
    $path = database_path("migrations/{$fileName}");

    $columns = $this->buildColumns($model->getTranslatableAttributes());

    $stub = <<<PHP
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

            \$table->unique(['{$foreignKey}', '{$localeColumn}']);
            \$table->softDeletes(); 
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('{$table}');
    }
};
PHP;

    if (!$this->files->isDirectory(database_path('migrations'))) {
      $this->files->makeDirectory(database_path('migrations'), 0755, true);
    }

    $this->files->put($path, $stub);
    $this->info("Migration créée avec succès : {$fileName}");

    return self::SUCCESS;
  }

  /**
   * Génère les colonnes avec une petite intelligence sur le type.
   */
  protected function buildColumns(array $fields): string
  {
    return collect($fields)->map(function ($field) {
      $field = Str::snake($field);

      // Logique de détection de type simple
      if (Str::endsWith($field, ['_at', 'date', 'time'])) {
        return "            \$table->timestamp('{$field}')->nullable();";
      }

      if (Str::startsWith($field, 'is_') || Str::startsWith($field, 'has_') || Str::startsWith($field, 'visible')) {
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

      // Par défaut, on utilise text pour les traductions (plus flexible que string)
      return "            \$table->text('{$field}')->nullable();";
    })->implode("\n");
  }

  protected function resolveModelClass(string $input): string
  {
    if (class_exists($input)) return $input;
    $candidate = "App\\Models\\{$input}";
    return class_exists($candidate) ? $candidate : $input;
  }
}
