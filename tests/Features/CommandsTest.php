<?php

use DbTranslatable\Tests\Fixtures\Models\Post;
use DbTranslatable\Tests\Fixtures\Models\PostTranslation;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;

use function Pest\Laravel\artisan;

beforeEach(function () {
    $this->tmp = sys_get_temp_dir().'/db-translatable-'.uniqid();
    (new Filesystem)->ensureDirectoryExists($this->tmp.'/migrations');
    $this->app->useDatabasePath($this->tmp);
    $this->app->useAppPath($this->tmp.'/app');
});

afterEach(function () {
    (new Filesystem)->deleteDirectory($this->tmp);
});

it('génère une migration nullable avec la bonne clé étrangère', function () {
    artisan('make:translation-migration', ['model' => Post::class])->assertExitCode(0);

    $files = glob($this->tmp.'/migrations/*_create_post_translations_table.php');
    expect($files)->toHaveCount(1);

    $content = file_get_contents($files[0]);

    expect($content)
        ->toContain("\$table->foreignId('post_id')")
        ->toContain("->references('id')")
        ->toContain("\$table->string('title')->nullable();")
        ->toContain("\$table->timestamp('published_at')->nullable();")
        ->toContain("\$table->unique(['post_id', 'locale']);")
        ->not->toContain('softDeletes');

    // Le fichier généré doit être du PHP valide
    expect(require $files[0])->toBeObject();
});

it('utilise une colonne textuelle pour une clé primaire textuelle', function () {
    artisan('make:translation-migration', ['model' => \DbTranslatable\Tests\Fixtures\Models\Product::class])->assertExitCode(0);

    $content = file_get_contents(glob($this->tmp.'/migrations/*_create_product_translations_table.php')[0]);

    expect($content)
        ->toContain("\$table->string('product_ref')")
        ->toContain("->references('code')");
});

it('échoue proprement pour un modèle inconnu ou non traduisible', function () {
    artisan('make:translation-migration', ['model' => 'Inexistant'])->assertExitCode(1);
    artisan('make:translation-migration', ['model' => PostTranslation::class])->assertExitCode(1);
    artisan('make:translation-migration')->assertExitCode(1);
});

it('génère le modèle de traduction avec la colonne de locale configurée', function () {
    config(['db-translatable.tables.locale_column' => 'lang']);

    $command = new class(new Filesystem) extends \DbTranslatable\Commands\MakeTranslationModel
    {
        public function generate(string $class): bool
        {
            return $this->generateForModel($class);
        }

        protected function pathForClass(string $class): string
        {
            return app_path('Generated/'.class_basename($class).'.php');
        }
    };
    $command->setLaravel($this->app);
    $command->setOutput(new \Illuminate\Console\OutputStyle(
        new \Symfony\Component\Console\Input\ArrayInput([]),
        new \Symfony\Component\Console\Output\BufferedOutput
    ));
    (fn () => $this->input = new \Symfony\Component\Console\Input\ArrayInput(['--force' => true], $this->getDefinition()))->call($command);

    expect($command->generate(Post::class))->toBeTrue();

    $content = file_get_contents($this->tmp.'/app/Generated/PostTranslation.php');

    expect($content)
        ->toContain('class PostTranslation extends Model')
        ->toContain("protected \$table = 'post_translations';")
        ->toContain("        'lang',")
        ->toContain("        'title',");
});

it('migre les données existantes vers la table de traductions', function () {
    DB::statement('ALTER TABLE posts ADD COLUMN title VARCHAR(255) NULL');
    DB::table('posts')->insert([
        ['slug' => 'a', 'title' => 'Ancien A', 'created_at' => now(), 'updated_at' => now(), 'deleted_at' => null],
        ['slug' => 'b', 'title' => 'Ancien B', 'created_at' => now(), 'updated_at' => now(), 'deleted_at' => now()],
    ]);

    artisan('translations:migrate', ['model' => Post::class, '--locale' => 'fr', '--force' => true])
        ->assertExitCode(0);

    // Relancer ne crée pas de doublon
    artisan('translations:migrate', ['model' => Post::class, '--locale' => 'fr', '--force' => true])
        ->assertExitCode(0);

    expect(PostTranslation::where('locale', 'fr')->orderBy('title')->pluck('title')->all())
        ->toBe(['Ancien A', 'Ancien B']);
});
