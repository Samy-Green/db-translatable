<?php

namespace DbTranslatable\Exceptions;

use RuntimeException;

/**
 * Levée en mode strict quand aucune traduction n'existe
 * pour la locale demandée, replis compris.
 */
class MissingTranslationException extends RuntimeException
{
    public static function make(string $attribute, string $locale): self
    {
        return new self("Traduction manquante pour l'attribut [{$attribute}] en locale [{$locale}] (replis inclus).");
    }
}
