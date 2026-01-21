<?php

namespace DbTranslatable\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static string current()
 * @method static void setCurrentLocale(string $locale)
 * @method static string fallback()
 * @method static bool useFallback(\DbTranslatable\Support\TranslationReadMode $mode)
 * @method static bool strict()
 * @see \DbTranslatable\Support\LocaleResolver
 */
class LocaleResolver extends Facade
{
  protected static function getFacadeAccessor()
  {
    return \DbTranslatable\Support\LocaleResolver::class;
  }
}
