<?php

namespace DbTranslatable\Facades;

use DbTranslatable\Support\TranslationReadMode;
use Illuminate\Support\Facades\Facade;

/**
 * @method static string current()
 * @method static void setCurrentLocale(string $locale)
 * @method static bool isAllowed(string $locale)
 * @method static void assertLocaleIsAllowed(string $locale)
 * @method static array fallbacksFor(string $currentLocale)
 * @method static string|null fallback()
 * @method static bool useFallback(TranslationReadMode $mode = TranslationReadMode::AUTO)
 * @method static bool strict()
 * @method static string|null resolve(bool $translationExists)
 * @method static mixed getMissingValue()
 * @method static void setMissingValue(mixed $value)
 *
 * @see \DbTranslatable\Support\LocaleResolver
 */
class LocaleResolver extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \DbTranslatable\Support\LocaleResolver::class;
    }
}
