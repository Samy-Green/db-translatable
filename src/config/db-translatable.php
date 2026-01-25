<?php

return [

  /*
  |--------------------------------------------------------------------------
  | Tables naming convention
  |--------------------------------------------------------------------------
  |
  | Définit la convention de nommage des tables de traductions.
  | Toutes les tables suivent le schéma : {prefix}{table_name}{suffix}
  | Cela permet de générer automatiquement le nom de la table de traduction
  | à partir du modèle principal.
  |
  | Exemple :
  |   Table principale : services
  |   Table de traduction : services_translations
  |
  */
  'tables' => [

    /*
    | Préfixe ajouté avant le nom de la table principale.
    | Utile pour regrouper les tables de traduction sous un namespace SQL.
    | Par défaut : vide
    */
    'prefix' => '',

    /*
    | Suffixe ajouté après le nom de la table principale.
    | Très utilisé pour les traductions : "_translations".
    */
    'suffix' => '_translations',

    /*
    | Nom de la colonne contenant la locale
    | dans la table de traduction.
    | Exemple : 'locale' = 'fr', 'en', 'es'
    */
    'locale_column' => 'locale',

    /*
    | Nom de la clé étrangère vers la table principale
    | Exemple : service_id
    | Si null : Laravel déduit automatiquement (snake_case + _id)
    */
    'foreign_key' => null,
  ],

  /*
  |--------------------------------------------------------------------------
  | Locale handling
  |--------------------------------------------------------------------------
  |
  | Gestion des locales : courante, fallback, modes stricts, locales autorisées.
  | Cette section contrôle :
  |   - Quelle langue utiliser pour lire/écrire
  |   - Que faire si la traduction est manquante
  |   - Quelles locales sont permises
  |
  */
  'locale' => [

    /*
    | Driver utilisé pour résoudre la locale courante
    | static | session | cookie …
    */
    'driver' => 'cookie',

    /*
    | Valeur par défaut si rien n’est résolu
    */
    'default' => config('app.locale', 'fr'),

    /*
    | Configuration spécifique aux drivers
    */
    'drivers' => [

      'session' => [
        'key' => 'translatable.locale',
      ],

      'cookie' => [
        'key'    => 'translatable_locale',
        'minutes' => 60 * 24 * 365,
      ],

      'static' => [
        'value' => config('app.locale', 'fr'),
      ],
    ],


    /*
    | Locale(s) de fallback globale(s)
    | Peut être une chaîne 'fr' ou un tableau ['fr', 'en']
    */
    'fallback' => ['en', 'fr'],

    /*
    | Fallbacks spécifiques par langue (Prioritaires)
    | Si la langue courante est 'es', on cherchera d'abord en 'it', 
    | puis on suivra la liste globale ci-dessus.
    | String ou tableau
    */
    'map_fallbacks' => [
      'en' => ['fr'],
      'es' => 'fr',
    ],

    /*
    | Indique si le fallback doit être utilisé quand la traduction
    | est absente. On peut définir un bool global ou un tableau
    | par mode de lecture (auto, forced, explicit).
    */
    'use_fallback' => [
      'auto' => true,      // $model->title
      'forced' => false,   // $model->useLocale('en')
      'explicit' => false, // $model->translation('en')
    ],



    /*
    | Mode strict : si activé, une exception est levée
    | quand une traduction est manquante au lieu de retourner
    | null ou la valeur de fallback.
    */
    'strict' => false,

    /*
    | Liste des locales autorisées pour le modèle.
    | Null = toutes les locales sont acceptées.
    | Exemple : ['fr', 'en', 'es']
    */
    'allowed' => null,

    /*
    | Autoriser les locales non listées dans 'allowed'.
    | false = exception si locale inconnue
    */
    'allow_unknown' => false,

    /*
    | Valeur retournée quand une traduction est absente
    | Si strict = false, fallback = null
    */
    'missing_value' => null,

    /*
    | Prévenir l’écriture si la locale utilisée est inconnue
    | (utile pour détecter des erreurs dans le code)
    */
    'prevent_writing_unknown_locale' => false,
  ],

  /*
  |--------------------------------------------------------------------------
  | Cache configuration
  |--------------------------------------------------------------------------
  |
  | Configuration du cache des traductions pour réduire les requêtes SQL.
  |
  */
  'cache' => [

    /*
    | Activer ou désactiver le cache des traductions
    */
    'enabled' => true,

    /*
    | Nom du store Laravel à utiliser (null = store par défaut)
    */
    'store' => null,

    /*
    | Préfixe des clés de cache pour éviter les collisions
    */
    'prefix' => 'db-translatable',

    /*
    | Durée de vie du cache (en secondes)
    | null = cache permanent
    */
    'ttl' => 3600,
  ],

  /*
  |--------------------------------------------------------------------------
  | Eloquent behavior
  |--------------------------------------------------------------------------
  |
  | Comportement des modèles Eloquent utilisant le trait HasTranslations
  |
  */
  'eloquent' => [

    /*
    | Chargement automatique des traductions (eager-load)
    | à la récupération du modèle principal
    */
    'autoload' => true,

    /*
    | Nom de la relation utilisée pour accéder aux traductions
    | Exemple : $model->translations
    */
    'relation' => 'translations',

    /*
    | Accès dynamique aux attributs traduisibles.
    | Exemple : $model->title au lieu de $model->getTranslatedAttribute('title')
    */
    'dynamic_access' => true,

    /*
    | Détermine si les scopes (whereT, orderByT) doivent utiliser
    | la cascade de fallbacks définie dans la configuration.
    */
    'use_fallback_in_scopes' => false,
  ],


  /*
   * PAS ENCORE UTILISÉ
   */

  /*
  |--------------------------------------------------------------------------
  | Serialization
  |--------------------------------------------------------------------------
  |
  | Contrôle comment les attributs traduits sont inclus lors
  | de la conversion d'un modèle en tableau ou JSON
  |
  */
  'serialization' => [

    /*
    | Ajouter les attributs traduits dans le tableau / JSON du modèle
    */
    'append' => true,

    /*
    | Inclure la locale dans chaque traduction lors de la sérialisation
    */
    'include_locale' => false,
  ],

  /*
  |--------------------------------------------------------------------------
  | Developer experience
  |--------------------------------------------------------------------------
  |
  | Options pour le debug et le logging des traductions manquantes
  |
  */
  'debug' => [

    /*
    | Activer le logging des traductions manquantes
    */
    'log_missing' => false,

    /*
    | Canal de logging à utiliser (null = canal par défaut)
    */
    'log_channel' => null,
  ],

];
