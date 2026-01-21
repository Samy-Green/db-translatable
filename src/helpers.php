<?php

use DbTranslatable\Support\LocaleResolver;

if (!function_exists('db_translatable')) {
  /**
   * Accès rapide au résolveur de locale du package.
   * * @return LocaleResolver
   */
  function db_translatable(): LocaleResolver
  {
    return app(LocaleResolver::class);
  }
}
