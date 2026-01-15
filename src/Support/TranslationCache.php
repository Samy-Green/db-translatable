<?php

namespace DbTranslatable\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * @internal
 */
class TranslationCache
{
  /**
   * Récupère les traductions depuis le cache ou les stocke.
   */
  public function remember(Model $model, callable $resolver): Collection
  {
    if (! $this->enabled()) {
      return $resolver();
    }

    return Cache::store($this->store())->remember(
      $this->key($model),
      $this->ttl(),
      $resolver
    );
  }

  /**
   * Supprime le cache d’un modèle.
   */
  public function forget(Model $model): void
  {
    if (! $this->enabled()) {
      return;
    }

    Cache::store($this->store())->forget(
      $this->key($model)
    );
  }

  /**
   * Génère la clé de cache.
   */
  protected function key(Model $model): string
  {
    return implode(':', [
      $this->prefix(),
      class_basename($model),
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
   * Store de cache.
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
    return config('db-translatable.cache.prefix', 'db-translatable');
  }

  /**
   * Durée de vie du cache.
   */
  protected function ttl(): ?int
  {
    return config('db-translatable.cache.ttl');
  }
}
