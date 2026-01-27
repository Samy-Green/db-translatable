<?php

namespace DbTranslatable\Concerns\Scopes;

use Illuminate\Database\Eloquent\Builder;

/**
 * Configuration des scopes
 * 
 * @method \Illuminate\Database\Eloquent\Builder forLocale(?string $locale, ?callable $callback = null, bool $reset = false)
 * @method \Illuminate\Database\Eloquent\Builder withoutFallbacks(?callable $callback = null, bool $reset = false)
 * @method \Illuminate\Database\Eloquent\Builder withFallbacks(null|string|array $locales = null, ?callable $callback = null, bool $reset = false)
 *
 * @internal
 */
trait ConfigureScopes
{
  /**
   * Configure the model's default scopes.
   *
   * @return void
   */
  protected function configureScopes(): void
  {
    //
  }

  /**
   * Définit la locale de référence pour cette requête uniquement.
   * @param Builder&object{_queryLocale?: bool} $query
   */
  public function scopeForLocale(Builder $query, ?string $locale, ?callable $callback = null, bool $reset = false): Builder
  {
    if ($locale !== null) {
      db_translatable()->assertLocaleIsAllowed($locale);
    }

    // 1. On sauvegarde l'ancienne valeur pour le reset
    $previousLocale = property_exists($query, '_queryLocale') ? $query->_queryLocale : null;

    // 2. On applique la nouvelle locale
    $query->_queryLocale = $locale;

    if ($callback) {
      $callback($query);

      // 3. Si reset est vrai, on restaure l'état précédent
      if ($reset) {
        $query->_queryLocale = $previousLocale;
      }
    }

    return $query;
  }


  /**
   * Désactive les fallbacks pour cette requête uniquement.
   * @param Builder&object{_enableFallback?: bool,_disableFallback?: bool,_fallbackLocales?: null|string|array} $query
   */
  public function scopeWithoutFallbacks(Builder $query, ?callable $callback = null, bool $reset = false): Builder
  {
    // Sauvegarde de l'état précédent
    $prevDisable = property_exists($query, '_disableFallback') ? $query->_disableFallback : null;
    $prevEnable = property_exists($query, '_enableFallback') ? $query->_enableFallback : null;

    $query->_disableFallback = true;
    $query->_enableFallback = false;

    if ($callback) {
      $callback($query);

      if ($reset) {
        $query->_disableFallback = $prevDisable;
        $query->_enableFallback = $prevEnable;
      }
    }

    return $query;
  }

  /**
   * Active les fallbacks pour cette requête uniquement.
   * @param Builder&object{_enableFallback?: bool,_disableFallback?: bool,_fallbackLocales?: null|string|array} $query
   */
  public function scopeWithFallbacks(Builder $query, null|string|array $locales = null, ?callable $callback = null, bool $reset = false): Builder
  {
    // Sauvegarde de l'état précédent
    $prevDisable = property_exists($query, '_disableFallback') ? $query->_disableFallback : null;
    $prevEnable = property_exists($query, '_enableFallback') ? $query->_enableFallback : null;
    $prevLocales = property_exists($query, '_fallbackLocales') ? $query->_fallbackLocales : null;

    $query->_enableFallback = true;
    $query->_disableFallback = false;
    $query->_fallbackLocales = $locales !== null ? (array) $locales : null;

    if ($callback) {
      $callback($query);

      if ($reset) {
        $query->_enableFallback = $prevEnable;
        $query->_disableFallback = $prevDisable;
        $query->_fallbackLocales = $prevLocales;
      }
    }

    return $query;
  }

  protected function getLocalesForScope(?string $locale, ?Builder $query = null): array
  {

    // 1. Déterminer la locale de base
    // Priorité : queryWithLocale() > paramètre $locale > Resolver global
    $current = ($query && isset($query->_queryLocale))
      ? $query->_queryLocale
      : ($locale ?? $this->localeResolver()->current());

    if ($locale !== null) {
      db_translatable()->assertLocaleIsAllowed($locale);
    }

    // 2. Gestion stricte du "Sans Fallback"
    if ($query && isset($query->_disableFallback) && $query->_disableFallback === true) {
      return [$current];
    }

    // 3. Gestion forcée du "Avec Fallback"
    if ($query && isset($query->_enableFallback) && $query->_enableFallback === true) {
      $fallbacks = $query->_fallbackLocales ?? $this->localeResolver()->fallbacksFor($current);
      return array_unique(array_merge([$current], $fallbacks));
    }

    // 4. Comportement par défaut (Config)
    if (!config('db-translatable.eloquent.use_fallback_in_scopes', false)) {
      return [$current];
    }

    return array_unique(array_merge(
      [$current],
      $this->localeResolver()->fallbacksFor($current)
    ));
  }
}
