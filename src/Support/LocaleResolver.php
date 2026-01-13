<?php

namespace DbTranslatable\Support;

use RuntimeException;

class LocaleResolver
{
  /**
   * Retourne la locale courante.
   */
  public function current(): string
  {
    $resolver = config('db-translatable.locale.current');

    $locale = is_callable($resolver)
      ? $resolver()
      : $resolver;

    if (empty($locale)) {
      throw new RuntimeException("La locale courante n'est pas définie !");
    }
    return (string) $locale;
  }

  /**
   * Retourne la locale de fallback.
   */
  public function fallback(): string
  {
    return (string) config('db-translatable.locale.fallback');
  }

  /**
   * Indique si le fallback est activé.
   */
  public function useFallback(): bool
  {
    return (bool) config('db-translatable.locale.use_fallback');
  }

  /**
   * Indique si le mode strict est activé.
   */
  public function strict(): bool
  {
    return (bool) config('db-translatable.locale.strict');
  }

  /**
   * Résout la locale finale à utiliser.
   *
   * @param  bool  $translationExists
   * @return string|null
   */
  public function resolve(bool $translationExists): ?string
  {
    $current = $this->current();

    if ($translationExists) {
      return $current;
    }

    if ($this->useFallback() && $this->fallback()) {
      return $this->fallback();
    }

    if ($this->strict()) {
      throw new RuntimeException(
        "Aucune traduction disponible pour la locale [{$current}]"
      );
    }

    return null;
  }

  /**
   * Définit la locale courante dans la config.
   */
  public function setCurrentLocale(string|callable $locale): void
  {
    // Modifie la config “courante”
    config(['db-translatable.locale.current' => $locale]);
  }
}
