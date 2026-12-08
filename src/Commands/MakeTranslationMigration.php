<?php

namespace DbTranslatable\Commands;

use DbTranslatable\Commands\Concerns\ResolvesTranslatableModels;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;

/**
 * Génère la migration de la table de traductions d'un modèle.
 */
class MakeTranslationMigration extends Command
{
    use ResolvesTranslatableModels;

    protected $signature = 'make:translation-migration
        {model? : Nom simple ou FQCN du modèle translatable}
        {--all : Générer les migrations pour tous les modèles ayant le trait HasTranslations}
        {--force : Créer la migration même si une migration existe déjà pour la table}';

    protected $description = 'Créer la migration de la table de traductions (clé étrangère en cascade)';

    /**
     * Décalage (en secondes) appliqué aux horodatages pour garder un ordre
     * stable quand plusieurs migrations sont générées d'un coup.
     */
    protected int $timestampOffset = 0;

    public function __construct(protected Filesystem $files)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        if ($this->option('all')) {
            $count = 0;

            foreach ($this->discoverTranslatableModels() as $class) {
                $count += $this->generateForModel($class) ? 1 : 0;
            }

            $this->info("Traitement terminé. {$count} migration(s) générée(s).");

            return self::SUCCESS;
        }

        $input = $this->argument('model');

        if (! $input) {
            $this->error("Veuillez spécifier un modèle ou utiliser l'option --all.");

            return self::FAILURE;
        }

        $modelClass = $this->resolveModelClass($input);

        if (! $this->isTranslatableModel($modelClass)) {
            $this->error("Le modèle {$modelClass} n'existe pas ou n'utilise pas le trait HasTranslations.");

            return self::FAILURE;
        }

        return $this->generateForModel($modelClass) ? self::SUCCESS : self::FAILURE;
    }

    /**
     * Génère la migration pour un modèle donné.
     */
    protected function generateForModel(string $modelClass): bool
    {
        /** @var Model&\DbTranslatable\Concerns\HasTranslations $model */
        $model = new $modelClass;

        $attributes = $model->getTranslatableAttributes();

        if ($attributes === []) {
            $this->warn("Le modèle {$modelClass} n'a pas de propriété \$translatable ou elle est vide.");

            return false;
        }

        $table = $this->translationTableFor($model);
        $directory = database_path('migrations');

        $this->files->ensureDirectoryExists($directory);

        if (! $this->option('force') && $this->migrationExists($directory, $table)) {
            if (! $this->confirm("Une migration pour la table [{$table}] semble déjà exister. En créer une nouvelle ?", false)) {
                return false;
            }
        }

        $timestamp = date('Y_m_d_His', time() + $this->timestampOffset++);
        $fileName = "{$timestamp}_create_{$table}_table.php";

        $this->files->put($directory.DIRECTORY_SEPARATOR.$fileName, $this->buildMigration(
            table: $table,
            parentTable: $model->getTable(),
            parentKey: $model->getKeyName(),
            foreignKeyDefinition: $this->foreignKeyDefinition($model),
            foreignKey: $model->getTranslationForeignKey(),
            localeColumn: $model->getLocaleColumn(),
            columns: $this->buildColumns($attributes),
        ));

        $this->info("Migration créée : {$fileName}");

        return true;
    }

    /**
     * Définition de la colonne de clé étrangère selon le type de clé du parent.
     */
    protected function foreignKeyDefinition(Model $model): string
    {
        $foreignKey = $model->getTranslationForeignKey();
        $traits = class_uses_recursive($model);

        return match (true) {
            in_array(HasUlids::class, $traits, true) => "\$table->foreignUlid('{$foreignKey}')",
            in_array(HasUuids::class, $traits, true) => "\$table->foreignUuid('{$foreignKey}')",
            $model->getKeyType() === 'string' => "\$table->string('{$foreignKey}')",
            default => "\$table->foreignId('{$foreignKey}')",
        };
    }

    protected function buildMigration(
        string $table,
        string $parentTable,
        string $parentKey,
        string $foreignKeyDefinition,
        string $foreignKey,
        string $localeColumn,
        string $columns
    ): string {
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

            {$foreignKeyDefinition}
                ->references('{$parentKey}')
                ->on('{$parentTable}')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            \$table->string('{$localeColumn}', 15)->index();

{$columns}

            \$table->unique(['{$foreignKey}', '{$localeColumn}']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('{$table}');
    }
};

PHP;
    }

    /**
     * Devine un type de colonne à partir du nom de l'attribut.
     * Toutes les colonnes sont nullables : une locale peut n'être que
     * partiellement traduite.
     *
     * @param  list<string>  $fields
     */
    protected function buildColumns(array $fields): string
    {
        return collect($fields)->map(function (string $field) {
            $field = Str::snake($field);

            $definition = match (true) {
                Str::endsWith($field, ['_at', 'date', 'time']) => "\$table->timestamp('{$field}')",
                Str::startsWith($field, ['is_', 'has_']) => "\$table->boolean('{$field}')",
                Str::endsWith($field, ['_nb', '_count', 'price', 'amount']) => "\$table->integer('{$field}')",
                Str::endsWith($field, ['title', 'name', 'slug', 'path', 'file', 'url', 'image', 'photo', 'value']) => "\$table->string('{$field}')",
                default => "\$table->text('{$field}')",
            };

            return "            {$definition}->nullable();";
        })->implode("\n");
    }

    protected function migrationExists(string $directory, string $table): bool
    {
        foreach ($this->files->files($directory) as $file) {
            if (str_contains($file->getFilename(), "create_{$table}_table")) {
                return true;
            }
        }

        return false;
    }
}
