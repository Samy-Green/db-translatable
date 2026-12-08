<?php

namespace DbTranslatable\Exceptions;

use RuntimeException;

/**
 * Levée quand `prevent_writing_unknown_locale` est actif et qu'on tente
 * d'écrire dans une locale qui n'existe pas encore pour l'enregistrement.
 */
class LocaleNotWritableException extends RuntimeException
{
    public static function make(string $locale): self
    {
        return new self("Écriture interdite pour la locale inconnue [{$locale}].");
    }
}
