<?php

namespace DbTranslatable\Support;

use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Session;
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
   * Retourne la locale courante en fonction du driver configuré.
   */
  public function current(): string
  {
    $driver = config('db-translatable.locale.driver', 'static');
    $locale = null;

    switch ($driver) {
      case 'session':
        $key = config('db-translatable.locale.drivers.session.key');
        $locale = Session::get($key);
        break;

      case 'cookie':
        $key = config('db-translatable.locale.drivers.cookie.key');

        // 1. On regarde d'abord si on vient de le définir dans cette requête (file d'attente)
        $locale = Cookie::queued($key)?->getValue();

        // 2. Si non, on regarde si le navigateur nous l'a envoyé
        if (!$locale) {
          $locale = Cookie::get($key);
        }
        break;

      case 'static':
        $locale = config('db-translatable.locale.drivers.static.value');
        break;
    }

    // Si le driver n'a rien renvoyé, on prend la valeur par défaut
    $locale = $locale ?: config('db-translatable.locale.default');

    if (empty($locale)) {
      throw new RuntimeException("La locale courante n'a pas pu être résolue !");
    }

    return (string) $locale;
  }


  /**
   * Définit la locale courante selon le driver actif avec validation.
   */
  public function setCurrentLocale(string $locale): void
  {
    // 1. Validation : Est-ce que la locale est autorisée ?
    $this->assertLocaleIsAllowed($locale);

    $driver = config('db-translatable.locale.driver', 'static');

    switch ($driver) {
      case 'session':
        $key = config('db-translatable.locale.drivers.session.key');
        Session::put($key, $locale);
        break;

      case 'cookie':
        $key = config('db-translatable.locale.drivers.cookie.key');
        $minutes = config('db-translatable.locale.drivers.cookie.minutes', 525600);
        Cookie::queue($key, $locale, $minutes);
        break;

      case 'static':
        config(['db-translatable.locale.drivers.static.value' => $locale]);
        break;
    }

    // 2. Synchronisation immédiate avec l'application Laravel
    app()->setLocale($locale);
  }

  /**
   * Vérifie si la locale fournie est autorisée selon la configuration.
   */
  protected function assertLocaleIsAllowed(string $locale): void
  {
    $allowed = config('db-translatable.locale.allowed');
    $allowUnknown = config('db-translatable.locale.allow_unknown', false);

    // 1. Si la liste est vide ou null, on considère que tout est autorisé
    if (empty($allowed)) {
      return;
    }

    // 2. Si la locale est dans la liste, c'est bon
    if (in_array($locale, $allowed)) {
      return;
    }

    // 3. Si elle n'est pas dans la liste, on vérifie si on autorise les inconnues
    if ($allowUnknown) {
      return;
    }

    // 4. Sinon, exception
    throw new \InvalidArgumentException(
      "La locale [{$locale}] n'est pas autorisée dans la configuration (allow_unknown est à false)."
    );
  }

  /**
   * Résout la liste ordonnée des locales de repli.
   */
  public function fallbacksFor(string $currentLocale): array
  {
    $fallbacks = [];

    // 1. Récupérer le mapping spécifique (string ou array)
    $specific = config("db-translatable.locale.map_fallbacks.$currentLocale");
    if ($specific) {
      $fallbacks = array_merge($fallbacks, (array) $specific);
    }


    // 2. Ajouter les fallbacks globaux (string ou array)
    $global = config('db-translatable.locale.fallback');
    if ($global) {
      $fallbacks = array_merge($fallbacks, (array) $global);
    }

    // 3. Nettoyage : retirer les valeurs vides, les doublons, et la locale actuelle
    return array_values(array_unique(array_filter($fallbacks, function ($loc) use ($currentLocale) {
      return !empty($loc) && $loc !== $currentLocale;
    })));
  }

  /**
   * Retourne la locale de fallback principale (pour compatibilité ascendante).
   */
  public function fallback(): string
  {
    $global = config('db-translatable.locale.fallback');
    if (is_array($global)) {
      return $global[0];
    }
    return (string) $global;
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
