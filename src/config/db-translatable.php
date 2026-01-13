<?php

return [

  /*
    |--------------------------------------------------------------------------
    | Tables naming convention
    |--------------------------------------------------------------------------
    |
    | All translation tables follow this convention:
    | {prefix}{table_name}{suffix}
    |
    | Example:
    |  - table: services
    |  - translation table: services_translations
    |
    */

  'tables' => [

    /*
        | Prefix added before base table name
        | Default: empty string
        */
    'prefix' => '',

    /*
        | Suffix appended to base table name
        | Default: "_translations"
        */
    'suffix' => '_translations',

    /*
        | Locale column name
        */
    'locale_column' => 'locale',

    /*
        | Foreign key name pattern
        | Example: service_id
        | If null, Laravel default is used
        */
    'foreign_key' => null,
  ],

  /*
    |--------------------------------------------------------------------------
    | Locale handling
    |--------------------------------------------------------------------------
    */

  'locale' => [

    /*
        | Current locale resolver
        | Can be a string or a Closure
        */
    // 'current' => fn() => app()->getLocale(),
    'current' => fn() => app()->getLocale(),

    /*
        | Default fallback locale
        */
    'fallback' => config('app.fallback_locale', 'en'),

    /*
        | Use fallback locale if translation is missing
        */
    'use_fallback' => true,

    /*
        | If true, missing translation throws an exception
        | Overrides fallback behavior
        */
    'strict' => false,
  ],

  /*
    |--------------------------------------------------------------------------
    | Cache configuration
    |--------------------------------------------------------------------------
    */

  'cache' => [

    /*
        | Enable or disable translations cache
        */
    'enabled' => true,

    /*
        | Cache store to use (null = default)
        */
    'store' => null,

    /*
        | Cache key prefix
        */
    'prefix' => 'db-translatable',

    /*
        | Cache lifetime (in seconds)
        | null = forever
        */
    'ttl' => 3600,
  ],

  /*
    |--------------------------------------------------------------------------
    | Eloquent behavior
    |--------------------------------------------------------------------------
    */

  'eloquent' => [

    /*
        | Automatically eager-load translations
        */
    'autoload' => true,

    /*
        | Relation name used on models
        | Example: $model->translations
        */
    'relation' => 'translations',

    /*
        | Allow dynamic attribute access
        | Example: $model->title
        */
    'dynamic_access' => true,
  ],

  /*
    |--------------------------------------------------------------------------
    | Serialization
    |--------------------------------------------------------------------------
    */

  'serialization' => [

    /*
        | Append translated attributes when model is converted to array/json
        */
    'append' => true,

    /*
        | Include locale in serialized translation
        */
    'include_locale' => false,
  ],

  /*
    |--------------------------------------------------------------------------
    | Developer experience
    |--------------------------------------------------------------------------
    */

  'debug' => [

    /*
        | Log missing translations
        */
    'log_missing' => false,

    /*
        | Log channel
        */
    'log_channel' => null,
  ],

];
