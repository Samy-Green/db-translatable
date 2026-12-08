<?php

namespace DbTranslatable\Support;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Cache applicatif des traductions d'un enregistrement.
 *
 * @internal
 */
class TranslationCache
{
    /**
     * Récupère les traductions depuis le cache ou les y stocke.
     *
     * Les modèles renvoyés sont toujours des copies : modifier une traduction
     * en mémoire ne doit jamais altérer la valeur conservée en cache
     * (cas des stores non sérialisés comme `array`).
     *
     * @param  callable(): Collection  $resolver
     */
    public function remember(Model $model, callable $resolver): Collection
    {
        // Un modèle non persisté n'a pas de clé : rien à mettre en cache
        if (! $this->enabled() || ! $model->exists || $model->getKey() === null) {
            return $resolver();
        }

        $translations = Cache::store($this->store())->remember(
            $this->key($model),
            $this->ttl(),
            $resolver
        );

        return $translations->map(fn (Model $translation) => clone $translation);
    }

    /**
     * Supprime le cache d'un modèle.
     */
    public function forget(Model $model): void
    {
        if (! $this->enabled() || $model->getKey() === null) {
            return;
        }

        Cache::store($this->store())->forget($this->key($model));
    }

    /**
     * Génère la clé de cache : préfixe, connexion, table et clé primaire.
     * La table (et non le nom court de la classe) évite les collisions
     * entre deux modèles homonymes de namespaces différents.
     */
    public function key(Model $model): string
    {
        return implode(':', [
            $this->prefix(),
            $model->getConnectionName() ?? 'default',
            $model->getTable(),
            $model->getKey(),
        ]);
    }

    /**
     * Cache activé ?
     */
    protected function enabled(): bool
    {
        return (bool) config('db-translatable.cache.enabled');
    }

    /**
     * Store de cache (null = store par défaut).
     */
    protected function store(): ?string
    {
        return config('db-translatable.cache.store');
    }

    /**
     * Préfixe de cache.
     */
    protected function prefix(): string
    {
        return (string) config('db-translatable.cache.prefix', 'db-translatable');
    }

    /**
     * Durée de vie du cache en secondes (null = permanent).
     */
    protected function ttl(): ?int
    {
        $ttl = config('db-translatable.cache.ttl');

        return $ttl === null ? null : (int) $ttl;
    }
}
