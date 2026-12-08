<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Convention de nommage des tables
    |--------------------------------------------------------------------------
    |
    | Utilisée par les commandes de génération (make:translation-migration,
    | make:translation-model). Le nom de la table de traduction suit le schéma :
    | {prefix}{singulier(table principale)}{suffix}
    |
    | Exemple : table principale "services" → table de traduction "service_translations".
    |
    */
    'tables' => [

        // Préfixe ajouté avant le nom de la table principale (défaut : vide).
        'prefix' => '',

        // Suffixe ajouté après le nom (singulier) de la table principale.
        'suffix' => '_translations',

        // Nom de la colonne contenant la locale ('fr', 'en', 'es'...).
        'locale_column' => 'locale',

        // Clé étrangère vers la table principale, pour TOUS les modèles.
        // null : convention Laravel ({modèle}_{clé primaire}, ex. service_id).
        // Un modèle peut la surcharger avec la propriété $translationForeignKey.
        'foreign_key' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Gestion des locales
    |--------------------------------------------------------------------------
    |
    | Quelle langue lire / écrire, que faire si une traduction manque,
    | et quelles locales sont permises.
    |
    */
    'locale' => [

        // Driver de résolution de la locale courante : static | session | cookie.
        'driver' => 'cookie',

        // Valeur par défaut si le driver ne renvoie rien (ou une locale non autorisée).
        'default' => config('app.locale', 'fr'),

        // Configuration spécifique à chaque driver.
        'drivers' => [

            'session' => [
                'key' => 'translatable.locale',
            ],

            'cookie' => [
                'key' => 'translatable_locale',
                'minutes' => 60 * 24 * 365,
            ],

            'static' => [
                'value' => config('app.locale', 'fr'),
            ],
        ],

        // Locale(s) de repli globale(s) : chaîne 'fr' ou tableau ['en', 'fr'].
        'fallback' => ['en', 'fr'],

        // Replis spécifiques par langue (prioritaires sur les replis globaux).
        // Exemple : pour 'es', on cherche d'abord 'fr', puis la liste globale.
        'map_fallbacks' => [
            'en' => ['fr'],
            'es' => 'fr',
        ],

        // Utiliser les replis quand la traduction est absente : bool global
        // ou tableau par mode de lecture.
        'use_fallback' => [
            'auto' => true,      // $model->title
            'forced' => false,   // $model->useLocale('en')->title
            'explicit' => false, // $model->translation('en')->title
        ],

        // Mode strict : lève MissingTranslationException quand une traduction
        // manque (replis compris) au lieu de renvoyer `missing_value`.
        'strict' => false,

        // Locales autorisées. null = toutes.  Exemple : ['fr', 'en', 'es'].
        // Une locale non autorisée lue depuis la session ou un cookie est ignorée.
        'allowed' => null,

        // Accepter malgré tout les locales absentes de 'allowed'.
        'allow_unknown' => false,

        // Valeur retournée quand une traduction est absente (hors mode strict).
        'missing_value' => null,

        // Interdire l'écriture dans une locale qui n'existe pas encore pour
        // l'enregistrement (utile pour détecter des erreurs dans le code).
        'prevent_writing_unknown_locale' => false,
    ],

    /*
    |--------------------------------------------------------------------------
    | Cache
    |--------------------------------------------------------------------------
    |
    | Cache des traductions, utilisé quand elles ne sont pas déjà chargées
    | (autoload désactivé ou requête sans chargement automatique).
    |
    */
    'cache' => [

        'enabled' => true,

        // Store Laravel à utiliser (null = store par défaut).
        'store' => null,

        // Préfixe des clés de cache.
        'prefix' => 'db-translatable',

        // Durée de vie en secondes (null = permanent).
        'ttl' => 3600,
    ],

    /*
    |--------------------------------------------------------------------------
    | Comportement Eloquent
    |--------------------------------------------------------------------------
    */
    'eloquent' => [

        // Chargement anticipé des traductions à chaque requête (scope global
        // "db-translatable.autoload", une seule requête par lot de modèles).
        'autoload' => true,

        // Nom de la relation vers les traductions ($model->translations).
        'relation' => 'translations',

        // Lecture dynamique des attributs traduits ($model->title).
        'dynamic_access' => true,

        // Ajouter les attributs traduits (locale courante) à toArray() / toJson().
        'serialize_translations' => true,

        // Les scopes (whereT, orderByT...) suivent-ils la cascade de replis ?
        'use_fallback_in_scopes' => false,

        // Attributs toujours lus / écrits sur la table principale.
        'skipped_getters' => [],
        'skipped_setters' => ['created_at', 'updated_at', 'deleted_at'],
    ],

];
