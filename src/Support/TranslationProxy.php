<?php

namespace DbTranslatable\Support;

use Illuminate\Database\Eloquent\Model;

/**
 * Proxy permettant d'accéder à une traduction spécifique
 * sans modifier la locale globale ou celle du modèle.
 */

/**
 * @internal
 */
class TranslationProxy
{
  public function __construct(
    protected Model $model,
    protected string $locale
  ) {}

  /**
   * Récupère l'instance réelle du modèle de traduction.
   */
  protected function getTranslationInstance(): Model
  {
    // On utilise la méthode existante de ton trait pour récupérer ou créer l'objet
    return $this->model->getTranslationOrNew($this->locale);
  }

  public function __get(string $key)
  {
    $useFallback = (new LocaleResolver())->useFallback(TranslationReadMode::EXPLICIT);
    return $this->model
      ->getTranslatedAttributeForLocale($key, $this->locale, $useFallback);
  }

  public function __set(string $key, $value)
  {
    $this->model
      ->setTranslatedAttributeForLocale($key, $value, $this->locale);
  }

  /**
   * Redirige les appels de méthodes (save, update, delete, touch...)
   * vers l'instance de traduction réelle.
   */
  public function __call(string $method, array $arguments)
  {
    $translation = $this->getTranslationInstance();

    // On appelle la méthode sur le modèle de traduction (ex: PostTranslation)
    $result = $translation->$method(...$arguments);

    // Si la méthode renvoie l'instance (fluent API), on renvoie le proxy pour chaîner
    return $result === $translation ? $this : $result;
  }
}
