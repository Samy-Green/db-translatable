<?php

namespace DbTranslatable\Commands\Concerns;

use DbTranslatable\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Symfony\Component\Finder\Finder;

/**
 * Résolution des modèles traduisibles pour les commandes Artisan.
 *
 * @internal
 */
trait ResolvesTranslatableModels
{
    /**
     * Résout un nom simple (Post), relatif (Blog/Post) ou complet (FQCN).
     */
    protected function resolveModelClass(string $input): string
    {
        $input = ltrim(str_replace('/', '\\', $input), '\\');

        if (class_exists($input)) {
            return $input;
        }

        $candidate = $this->modelsNamespace().$input;

        return class_exists($candidate) ? $candidate : $input;
    }

    /**
     * Indique si une classe est un modèle Eloquent utilisant HasTranslations.
     */
    protected function isTranslatableModel(string $class): bool
    {
        return class_exists($class)
            && is_subclass_of($class, Model::class)
            && ! (new \ReflectionClass($class))->isAbstract()
            && in_array(HasTranslations::class, class_uses_recursive($class), true);
    }

    /**
     * Liste les modèles traduisibles du dossier app/Models (récursif).
     *
     * @return list<class-string<Model>>
     */
    protected function discoverTranslatableModels(): array
    {
        $path = app_path('Models');

        if (! is_dir($path)) {
            return [];
        }

        $models = [];

        foreach ((new Finder)->files()->in($path)->name('*.php')->sortByName() as $file) {
            $class = $this->modelsNamespace().str_replace(['/', '.php'], ['\\', ''], $file->getRelativePathname());

            if ($this->isTranslatableModel($class)) {
                $models[] = $class;
            }
        }

        return $models;
    }

    /**
     * Nom de la table de traduction : préfixe + singulier(table) + suffixe.
     */
    protected function translationTableFor(Model $model): string
    {
        return config('db-translatable.tables.prefix', '')
            .Str::singular($model->getTable())
            .config('db-translatable.tables.suffix', '_translations');
    }

    protected function modelsNamespace(): string
    {
        return $this->applicationNamespace().'Models\\';
    }

    /**
     * Namespace racine de l'application (« App\ » si indétectable).
     */
    protected function applicationNamespace(): string
    {
        try {
            return rtrim(app()->getNamespace(), '\\').'\\';
        } catch (\RuntimeException) {
            return 'App\\';
        }
    }
}
