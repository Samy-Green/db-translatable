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
  /**
   * @param Model $model  Le modèle parent
   * @param string $locale La locale ciblée
   */
  public function __construct(
    protected Model $model,
    protected string $locale
  ) {}

  /**
   * Accès en lecture :
   * $model->translation('en')->title
   */
  public function __get(string $key)
  {
    $useFallback = (new LocaleResolver())->useFallback(TranslationReadMode::EXPLICIT);
    return $this->model
      ->getTranslatedAttributeForLocale($key, $this->locale, $useFallback);
  }

  /**
   * Accès en écriture :
   * $model->translation('en')->title = 'Hello'
   */
  public function __set(string $key, $value)
  {
    $this->model
      ->setTranslatedAttributeForLocale($key, $value, $this->locale);
  }
}
