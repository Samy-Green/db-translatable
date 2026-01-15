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
        | Locale courante (resolver)
        | Peut être un callback pour être dynamique (ex: par utilisateur)
        | Exemple : app()->getLocale()
        */
    'current' => fn() => app()->getLocale(),

    /*
        | Locale de fallback si la traduction demandée n'existe pas
        | Par défaut : app.fallback_locale ou 'en'
        */
    'fallback' => config('app.fallback_locale', 'en'),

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
