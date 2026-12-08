<?php

namespace DbTranslatable\Exceptions;

use InvalidArgumentException;

/**
 * Levée quand une locale n'est pas autorisée par la configuration
 * (`db-translatable.locale.allowed` sans `allow_unknown`).
 */
class LocaleNotAllowedException extends InvalidArgumentException
{
    public static function make(string $locale): self
    {
        return new self("La locale [{$locale}] n'est pas autorisée par la configuration (db-translatable.locale.allowed).");
    }
}
