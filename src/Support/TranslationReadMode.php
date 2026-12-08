<?php

namespace DbTranslatable\Support;

/**
 * Mode de lecture d'un attribut traduit.
 *
 * Chaque mode peut activer ou non les replis de locale
 * (voir `db-translatable.locale.use_fallback`).
 */
enum TranslationReadMode: string
{
    /** Lecture implicite dans la locale courante : `$model->title`. */
    case AUTO = 'auto';

    /** Lecture après `$model->useLocale('en')` ou dans `withLocale()`. */
    case FORCED = 'forced';

    /** Lecture explicite : `$model->translation('en')->title`. */
    case EXPLICIT = 'explicit';
}
