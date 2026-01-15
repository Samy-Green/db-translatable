<?php

namespace DbTranslatable\Support;

use RuntimeException;

enum TranslationReadMode: string
{
  case AUTO = 'auto';      // $model->title
  case FORCED = 'forced';  // useLocale()
  case EXPLICIT = 'explicit'; // translation('en')
}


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
   * Indique si le mécanisme de fallback est activé
   * pour un mode de lecture donné.
   *
   * Le fallback peut être configuré de deux façons :
   *  - bool global : true / false
   *  - tableau par mode :
   *    [
   *      'auto'     => true,
   *      'forced'   => false,
   *      'explicit' => false,
   *    ]
   *
   * @param TranslationReadMode $mode
   * @return bool
   */
  public function useFallback(
    TranslationReadMode $mode = TranslationReadMode::AUTO
  ): bool {
    /**
     * Récupération de la configuration brute.
     */
    $useFallback = config('db-translatable.locale.use_fallback');

    /**
     * Si la configuration est un tableau,
     * on tente de lire la valeur correspondant au mode.
     */
    if (is_array($useFallback)) {
      return (bool) ($useFallback[$mode->value] ?? false);
    }

    /**
     * Sinon, on considère que c'est une valeur globale.
     */
    return (bool) $useFallback;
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

  /**
   * Lire la valeur par en cas de manquement
   * 
   */
  public function getMissingValue()
  {
    return config('db-translatable.locale.missing_value');
  }
  public function setMissingValue($value)
  {
    return config(['db-translatable.locale.missing_value' => $value]);
  }
}
