# DB-Translatable

[![tests](https://github.com/Samy-Green/db-translatable/actions/workflows/tests.yml/badge.svg)](https://github.com/Samy-Green/db-translatable/actions/workflows/tests.yml)
[![Latest Version](https://img.shields.io/packagist/v/bouleluciole/db-translatable.svg)](https://packagist.org/packages/bouleluciole/db-translatable)
[![PHP](https://img.shields.io/packagist/php-v/bouleluciole/db-translatable.svg)](https://packagist.org/packages/bouleluciole/db-translatable)
[![License](https://img.shields.io/packagist/l/bouleluciole/db-translatable.svg)](LICENSE)

**DB-Translatable** est une solution robuste et performante pour gérer les traductions de vos modèles Eloquent dans des tables dédiées. Contrairement au stockage JSON, cette approche permet des recherches SQL natives, un typage strict et une intégrité référentielle totale.

Le package respecte strictement les conventions **snake_case** et **lowercase** pour une compatibilité parfaite avec les outils comme Prisma ou les standards de bases de données modernes.

> **Version 1.0** — nouvelle version majeure : corrections de sécurité et de performances, sérialisation des attributs traduits, duplication des traductions... Voir le [CHANGELOG](CHANGELOG.md) et le [guide de migration depuis 0.x](UPGRADE.md).

---

## 📋 Table des matières

- [Installation](#-installation)
- [Configuration](#️-configuration)
  - [Tables et conventions](#tables-et-conventions)
  - [Gestion des locales](#gestion-des-locales)
  - [Cache](#cache)
  - [Comportement Eloquent](#comportement-eloquent)
- [Mise en place](#-mise-en-place)
  - [Définir un modèle traduisible](#1-définir-un-modèle-traduisible)
  - [Générer l'infrastructure](#2-générer-linfrastructure)
  - [Configuration avancée du modèle](#3-configuration-avancée-du-modèle)
- [Gestion de la langue](#-gestion-de-la-langue)
  - [Via le Helper](#via-le-helper)
  - [Via la Facade](#via-la-facade)
  - [Drivers disponibles](#drivers-disponibles)
- [Manipulation des données](#-manipulation-des-données)
  - [Accès direct](#accès-direct-via-locale-courante)
  - [Locale forcée](#forcer-une-locale-temporairement)
  - [Accès explicite](#accès-explicite-via-translationproxy)
  - [Exécuter un callback dans une locale](#exécuter-un-callback-dans-une-locale)
  - [Récupérer toutes les traductions](#récupérer-toutes-les-traductions)
- [Suppression de traductions](#-suppression-de-traductions)
- [Informations et utilitaires](#-informations-et-utilitaires)
- [Query Scopes](#-query-scopes)
  - [Scopes de base (T)](#scopes-de-base-t)
  - [Scopes stricts (StrictT)](#scopes-stricts-strictt)
  - [Scopes intelligents (Smart)](#scopes-intelligents-smart)
  - [Scopes de vérification](#scopes-de-vérification)
  - [Scopes de recherche](#scopes-de-recherche)
  - [Configuration des scopes](#configuration-des-scopes)
- [Migration des données existantes](#-migration-des-données-existantes)
- [Commandes Artisan](#️-commandes-artisan)
- [Fallbacks et cascade](#-fallbacks-et-cascade)
- [Gestion du cache](#️-gestion-du-cache)
- [Cas d'usage avancés](#-cas-dusage-avancés)
- [Bonnes pratiques](#-bonnes-pratiques)
- [Tests](#-tests)

---

## 🚀 Installation

**Prérequis :** PHP 8.2+ et Laravel 11, 12 ou 13.

1. **Installer via Composer** :

   ```bash
   composer require bouleluciole/db-translatable
   ```

2. **Publier la configuration** :
   ```bash
   php artisan vendor:publish --tag=db-translatable-config
   ```

> **Note :** Le package utilise le _Laravel Auto-Discovery_. Le Service Provider est enregistré automatiquement via les métadonnées du `composer.json`.

---

## ⚙️ Configuration

Le fichier `config/db-translatable.php` centralise le comportement du package :

### Tables et conventions

```php
'tables' => [
    'prefix' => '',                  // Préfixe des tables de traduction
    'suffix' => '_translations',     // Suffixe des tables de traduction
    'locale_column' => 'locale',     // Nom de la colonne locale
    'foreign_key' => null,           // Clé étrangère (null = auto)
],
```

**Exemple** : Pour un modèle `Post`, la table de traduction sera `post_translations`.

### Gestion des locales

```php
'locale' => [
    // Driver de résolution de la locale
    'driver' => 'cookie',  // 'static' | 'session' | 'cookie'

    // Locale par défaut
    'default' => config('app.locale', 'fr'),

    // Configuration par driver
    'drivers' => [
        'session' => [
            'key' => 'translatable.locale',
        ],
        'cookie' => [
            'key'    => 'translatable_locale',
            'minutes' => 60 * 24 * 365,  // 1 an
        ],
        'static' => [
            'value' => config('app.locale', 'fr'),
        ],
    ],

    // Fallbacks globaux
    'fallback' => ['en', 'fr'],

    // Fallbacks spécifiques par langue
    'map_fallbacks' => [
        'en' => ['fr'],
        'es' => 'fr',
    ],

    // Utilisation des fallbacks par mode
    'use_fallback' => [
        'auto' => true,      // $model->title
        'forced' => false,   // $model->useLocale('en')
        'explicit' => false, // $model->translation('en')
    ],

    // Mode strict (lève une exception si traduction manquante)
    'strict' => false,

    // Locales autorisées (null = toutes)
    'allowed' => null,  // ['fr', 'en', 'es']

    // Autoriser les locales non listées
    'allow_unknown' => false,

    // Valeur retournée si traduction manquante
    'missing_value' => null,

    // Empêcher l'écriture de locales inconnues
    'prevent_writing_unknown_locale' => false,
],
```

### Cache

```php
'cache' => [
    'enabled' => true,              // Activer le cache
    'store' => null,                // Store Laravel (null = défaut)
    'prefix' => 'db-translatable',  // Préfixe des clés
    'ttl' => 3600,                  // Durée de vie en secondes
],
```

### Comportement Eloquent

```php
'eloquent' => [
    // Chargement anticipé des traductions (une requête par lot de modèles)
    'autoload' => true,

    // Nom de la relation
    'relation' => 'translations',

    // Accès dynamique aux attributs ($model->title)
    'dynamic_access' => true,

    // Attributs traduits inclus dans toArray() / toJson()
    'serialize_translations' => true,

    // Utiliser les fallbacks dans les scopes
    'use_fallback_in_scopes' => false,

    // Colonnes à ignorer en lecture
    'skipped_getters' => [],

    // Colonnes à ignorer en écriture
    'skipped_setters' => ['created_at', 'updated_at', 'deleted_at'],
],
```

---

## 🏗️ Mise en place

### 1. Définir un modèle traduisible

Ajoutez le trait `HasTranslations` et listez les attributs traduisibles :

```php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use DbTranslatable\Concerns\HasTranslations;

class Post extends Model
{
    use HasTranslations;

    public array $translatable = ['title', 'content', 'slug'];
}
```

### 2. Générer l'infrastructure

```bash
# Générer la migration de traduction
php artisan make:translation-migration Post

# Générer le modèle de traduction
php artisan make:translation-model Post

# Exécuter les migrations
php artisan migrate
```

Cela créera :

- La table `post_translations` avec les colonnes traduisibles
- Le modèle `PostTranslation`

### 3. Configuration avancée du modèle

```php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use DbTranslatable\Concerns\HasTranslations;

class Post extends Model
{
    use HasTranslations, SoftDeletes;

    /**
     * Les attributs qui peuvent être traduits.
     * Ces champs doivent exister dans la table 'post_translations'.
     */
    protected array $translatable = [
        'title',
        'content',
        'slug_translated',
    ];

    /**
     * OPTIONNEL : Définit explicitement le modèle de traduction.
     * Par défaut : NomDuModele + 'Translation' (ex: PostTranslation).
     */
    protected string $translationModel = PostTranslation::class;

    /**
     * OPTIONNEL : Clé étrangère dans la table de traduction.
     * Par défaut : configuration `tables.foreign_key`, sinon convention Laravel (post_id).
     */
    protected string $translationForeignKey = 'post_id';

    /**
     * OPTIONNEL : Liste des colonnes à ignorer lors de l'ACCÈS (getAttribute).
     * Ces colonnes seront toujours lues sur la table parente 'posts'.
     */
    protected array $skippedGetters = [
        'internal_reference',
    ];

    /**
     * OPTIONNEL : Liste des colonnes à ignorer lors de la MODIFICATION (setAttribute).
     * Utile si vous voulez que 'slug' soit géré par le modèle parent uniquement.
     */
    protected array $skippedSetters = [
        'slug',
        'user_id',
    ];

    /**
     * Attributs de base du modèle (table 'posts').
     */
    protected $fillable = [
        'slug',
        'user_id',
        'internal_reference',
        'is_published',
    ];
}
```

---

## 🌍 Gestion de la langue

Le package permet de définir la langue de manière persistante ou temporaire via le `LocaleResolver`.

### Via le Helper

Le helper `db_translatable()` est le moyen le plus rapide d'interagir avec la configuration.

```php
// Définir la langue (sera stockée en cookie/session selon le driver)
db_translatable()->setCurrentLocale('en');

// Récupérer la langue active
echo db_translatable()->current();  // 'en'

// Récupérer la langue de fallback
echo db_translatable()->fallback();  // 'fr'

// Vérifier si les fallbacks sont activés
$useFallback = db_translatable()->useFallback();  // true/false

// Vérifier si le mode strict est activé
$strict = db_translatable()->strict();  // true/false
```

### Via la Facade

```php
use DbTranslatable\Facades\LocaleResolver;

LocaleResolver::setCurrentLocale('es');

echo LocaleResolver::current();  // 'es'
```

### Drivers disponibles

#### Static

La locale est fixe, définie dans la config.

```php
'driver' => 'static',
'drivers' => [
    'static' => [
        'value' => 'fr',
    ],
],
```

#### Session

La locale est stockée en session Laravel.

```php
'driver' => 'session',
'drivers' => [
    'session' => [
        'key' => 'translatable.locale',
    ],
],
```

#### Cookie

La locale est stockée dans un cookie (recommandé pour les applications web).

```php
'driver' => 'cookie',
'drivers' => [
    'cookie' => [
        'key'    => 'translatable_locale',
        'minutes' => 60 * 24 * 365,  // 1 an
    ],
],
```

---

## 📝 Manipulation des données

### Accès direct via locale courante

```php
// Créer un post
$post = Post::create(['slug' => 'mon-post']);

// Définir la traduction pour la locale courante
$post->title = 'Titre FR';
$post->content = 'Contenu en français';
$post->save();

// Lire la traduction (locale courante)
echo $post->title;  // 'Titre FR'

// Changer de langue
db_translatable()->setCurrentLocale('en');

// Définir la traduction anglaise
$post->title = 'English Title';
$post->save();

echo $post->title;  // 'English Title'
```

### Forcer une locale temporairement

```php
// Forcer une locale pour cette instance uniquement
$post->useLocale('en');
echo $post->title;  // 'English Title'

$post->useLocale('fr');
echo $post->title;  // 'Titre FR'

// Réinitialiser la locale forcée
$post->resetLocale();
echo $post->title;  // Retour à la locale courante
```

### Accès explicite via TranslationProxy

Le `TranslationProxy` permet d'accéder directement à une traduction spécifique sans modifier la locale globale ou celle du modèle.

```php
// Lecture
echo $post->translation('fr')->title;  // 'Titre FR'
echo $post->translation('en')->title;  // 'English Title'

// Écriture
$post->translation('es')->title = 'Título en español';
$post->translation('es')->content = 'Contenido en español';
$post->save();

// Appeler des méthodes sur la traduction
$post->translation('en')->update(['title' => 'Updated Title']);

// Chaînage fluent
$post->translation('de')
    ->fill(['title' => 'Deutscher Titel'])
    ->save();
```

### Exécuter un callback dans une locale

La méthode `withLocale` permet d'exécuter un callback en forçant temporairement une locale, puis restaure automatiquement l'état précédent.

```php
$post->withLocale('en', function ($model) {
    $model->title = 'Hello World';
    $model->content = 'This is content in English';
});

// La locale précédente est automatiquement restaurée
echo $post->title;  // Utilise la locale courante

// Même en cas d'exception, la locale est restaurée
try {
    $post->withLocale('de', function ($model) {
        $model->title = 'Deutscher Titel';
        throw new Exception('Erreur !');
    });
} catch (Exception $e) {
    // La locale a été restaurée malgré l'exception
}
```

### Récupérer toutes les traductions

```php
// Récupérer toutes les traductions d'un champ
$translations = $post->getTranslations('title');
// ['fr' => 'Titre FR', 'en' => 'English Title', 'es' => 'Título en español']

// Récupérer toutes les traductions de tous les champs
$allTranslations = $post->getTranslations();
/*
[
    'fr' => ['title' => 'Titre FR', 'content' => '...', 'slug' => '...'],
    'en' => ['title' => 'English Title', 'content' => '...', 'slug' => '...'],
    'es' => ['title' => 'Título en español', 'content' => '...', 'slug' => '...'],
]
*/

// Accéder comme un attribut
$locales = $post->available_locales;
// ['fr', 'en', 'es']
```

---

## 🗑️ Suppression de traductions

```php
// Supprimer une traduction spécifique
$post->deleteTranslation('fr');

// Supprimer plusieurs traductions
$post->deleteTranslation(['fr', 'en']);

// Supprimer toutes les traductions sauf certaines
$post->deleteTranslationsExcept(['fr', 'en']);

// Supprimer le modèle et toutes ses traductions
$post->delete();

// Avec SoftDeletes : force delete
$post->forceDelete();
```

> Les suppressions de traductions sont **définitives** (`forceDelete` si le modèle de traduction utilise `SoftDeletes`) et invalident le cache.

---

## 🔍 Informations et utilitaires

```php
// Liste des attributs traduisibles
$translatable = $post->getTranslatableAttributes();
// ['title', 'content', 'slug']

// Vérifier si un attribut est traduisible
if ($post->isTranslatableAttribute('title')) {
    // ...
}

// Locales disponibles pour cet enregistrement
$locales = $post->getAvailableLocales();
// ['fr', 'en', 'es']

// Ou via l'attribut
$locales = $post->available_locales;

// Vérifier si une traduction existe
if ($post->hasLocale('en')) {
    // La traduction anglaise existe
}

// Récupérer la locale actuellement utilisée
$locale = $post->getLocaleToUse();  // 'fr'

// Nom de la relation de traduction
$relationName = $post->getTranslationsRelationName();  // 'translations'

// Nom de la clé étrangère
$foreignKey = $post->getTranslationForeignKey();  // 'post_id'

// Classe du modèle de traduction
$translationClass = $post->getTranslationModelClass();  // 'App\Models\PostTranslation'

// Instance de traduction d'une locale (null si absente)
$en = $post->getTranslation('en');

// Instance existante ou nouvelle (non persistée) pour une locale
$es = $post->getTranslationOrNew('es');

// Des traductions ont-elles été modifiées sans être sauvegardées ?
$post->hasDirtyTranslations();  // true / false
```

### Sérialisation (API, JSON)

Les attributs traduits (locale courante, replis compris) sont ajoutés à `toArray()` / `toJson()`, en respectant `$hidden` et `$visible`. Les réponses JSON de vos contrôleurs les contiennent donc directement :

```php
$post->toArray();
// ['id' => 1, 'slug' => 'hello', ..., 'title' => 'Bonjour', 'content' => '...']
```

La sérialisation ne lève jamais d'exception, même en mode strict. Pour la désactiver : `'eloquent.serialize_translations' => false`. Si la relation est chargée, elle apparaît aussi sous la clé `translations` (ajoutez-la à `$hidden` si besoin).

### Duplication

`replicate()` duplique aussi les traductions : la copie est indépendante de l'original.

```php
$copy = $post->replicate();
$copy->slug = 'copie';
$copy->title = 'Copie';   // ne modifie pas l'original
$copy->save();            // enregistre la copie et toutes ses traductions
```

---

## 🎯 Query Scopes

Le package offre une gamme complète de scopes pour interroger les traductions en base de données.

### Scopes de base (T)

Les scopes terminant par `T` utilisent la locale courante **avec fallback** (selon la configuration).

#### WHERE

```php
// WHERE simple
Post::whereT('title', 'Bonjour')->get();
Post::whereT('title', 'LIKE', '%Laravel%')->get();

// OR WHERE
Post::whereT('title', 'Hello')
    ->orWhereT('title', 'Bonjour')
    ->get();

// WHERE NOT
Post::whereNotT('title', 'Test')->get();

// Callback (nested where)
Post::whereT(function($q) {
    $q->where('title', 'LIKE', '%Laravel%')
      ->orWhere('content', 'LIKE', '%PHP%');
})->get();
```

#### NULL / NOT NULL

```php
Post::whereNullT('title')->get();
Post::whereNotNullT('title')->get();
Post::orWhereNullT('content')->get();
```

#### BETWEEN / NOT BETWEEN

```php
Post::whereBetweenT('title', ['A', 'M'])->get();
Post::whereNotBetweenT('title', ['N', 'Z'])->get();
Post::orWhereBetweenT('title', ['A', 'F'])->get();
```

#### IN / NOT IN

```php
Post::whereInT('title', ['Hello', 'Bonjour', 'Hola'])->get();
Post::whereNotInT('title', ['Test', 'Demo'])->get();
Post::orWhereInT('title', ['Hello', 'Hi'])->get();
```

#### LIKE

```php
Post::whereLikeT('title', '%Laravel%')->get();
Post::orWhereLikeT('content', '%PHP%')->get();
```

#### ORDER BY

```php
// Trier par colonne traduite
Post::orderByT('title', 'asc')->get();
Post::orderByT('title', 'desc')->get();

// Latest / Oldest
Post::latestT('created_at')->get();
Post::oldestT('created_at')->get();
```

#### GROUP BY

```php
Post::groupByT('title')->get();
```

#### Locale spécifique

Tous les scopes `T` acceptent un paramètre `$locale` optionnel. Il est **prioritaire** sur `forLocale()`, lui-même prioritaire sur la locale courante :

```php
// Rechercher uniquement dans la locale 'en'
Post::whereT('title', 'Hello', locale: 'en')->get();

// Trier par titre français
Post::orderByT('title', 'asc', 'fr')->get();
```

### Scopes stricts (StrictT)

Les scopes terminant par `StrictT` recherchent **uniquement dans la locale spécifiée**, sans fallback.

```php
// WHERE strict (sans fallback)
Post::whereStrictT('title', 'Hello', locale: 'en')->get();

// OR WHERE strict
Post::whereStrictT('title', 'Hello', locale: 'en')
    ->orWhereStrictT('title', 'Bonjour', locale: 'fr')
    ->get();

// WHERE NOT strict
Post::whereNotStrictT('title', 'Test', locale: 'en')->get();

// NULL / NOT NULL strict
Post::whereNullStrictT('title', 'en')->get();
Post::whereNotNullStrictT('content', 'fr')->get();

// BETWEEN strict
Post::whereBetweenStrictT('title', ['A', 'M'], 'en')->get();

// IN strict
Post::whereInStrictT('title', ['Hello', 'Hi'], 'en')->get();

// LIKE strict
Post::whereLikeStrictT('title', '%Laravel%', 'en')->get();

// SEARCH strict
Post::searchStrictT('title', 'Laravel', 'en')->get();

// ORDER BY strict
Post::orderByStrictT('title', 'asc', 'en')->get();

// GROUP BY strict
Post::groupByStrictT('title', 'en')->get();

// LATEST / OLDEST strict
Post::latestStrictT('created_at', 'en')->get();
Post::oldestStrictT('created_at', 'en')->get();
```

### Scopes intelligents (Smart)

Les scopes terminant par `Smart` détectent automatiquement si la colonne est traduisible ou non, et appliquent le scope approprié.

```php
// WHERE smart : détecte automatiquement si 'title' est traduisible
Post::whereSmart('title', 'Hello')->get();  // Utilise whereT

// Si la colonne n'est pas traduisible, utilise le WHERE standard
Post::whereSmart('status', 'published')->get();  // Utilise where

// Combinaison de colonnes traduites et non traduites
Post::whereSmart('title', 'LIKE', '%Laravel%')
    ->whereSmart('status', 'published')
    ->whereSmart('is_featured', true)
    ->get();

// Tous les scopes ont une variante Smart
Post::whereNotSmart('title', 'Test')->get();
Post::orWhereSmart('content', 'LIKE', '%PHP%')->get();
Post::whereNullSmart('title')->get();
Post::whereNotNullSmart('content')->get();
Post::whereBetweenSmart('title', ['A', 'M'])->get();
Post::whereInSmart('title', ['Hello', 'Hi'])->get();
Post::whereLikeSmart('title', '%Laravel%')->get();
Post::orderBySmart('title', 'desc')->get();
Post::groupBySmart('title')->get();
Post::latestSmart('created_at')->get();
Post::oldestSmart('created_at')->get();

// Variantes strictes Smart
Post::whereStrictSmart('title', 'Hello', locale: 'en')->get();
Post::orderByStrictSmart('title', 'asc', 'en')->get();
```

### Scopes de vérification

#### Vérifier l'existence de traductions

```php
// Posts ayant une traduction en anglais
Post::hasTranslation('en')->get();

// Posts n'ayant PAS de traduction en français
Post::doesntHaveTranslation('fr')->get();

// Posts ayant des traductions dans TOUTES les locales données
Post::hasTranslations(['fr', 'en', 'es'])->get();

// Posts ayant une traduction dans AU MOINS UNE des locales
Post::hasAnyTranslation(['fr', 'en'])->get();

// Posts n'ayant AUCUNE traduction dans les locales données
Post::doesntHaveAnyTranslation(['fr', 'en'])->get();
```

#### Vérifier la complétude des traductions

```php
// Posts dont TOUTES les colonnes traduites sont remplies pour la locale
Post::whereTranslationComplete('fr')->get();

// Posts ayant AU MOINS UNE colonne traduite remplie
Post::whereTranslationPartial('en')->get();

// Posts dont TOUTES les colonnes traduites sont vides
Post::whereTranslationEmpty('es')->get();

// Posts ayant des traductions complètes pour TOUTES les locales
Post::whereAllTranslationsComplete(['fr', 'en', 'es'])->get();
```

#### Vérifier des colonnes spécifiques

```php
// Posts ayant le champ 'title' traduit en français
Post::whereColumnTranslated('title', 'fr')->get();

// Posts n'ayant PAS le champ 'content' traduit en anglais
Post::whereColumnNotTranslated('content', 'en')->get();

// Posts ayant TOUTES les colonnes spécifiées traduites
Post::whereColumnsTranslated(['title', 'content'], 'fr')->get();

// Posts ayant AU MOINS UNE des colonnes traduites
Post::whereAnyColumnTranslated(['title', 'content'], 'en')->get();
```

#### Compter les traductions

```php
// Ajouter le nombre de traductions à chaque post
$posts = Post::withTranslationCount()->get();
echo $posts->first()->translations_count;  // 3

// Posts ayant exactement N traductions
Post::hasExactlyTranslations(3)->get();

// Posts ayant au moins N traductions
Post::hasMinTranslations(2)->get();

// Posts ayant au maximum N traductions
Post::hasMaxTranslations(5)->get();
```

### Scopes de recherche

#### Recherche simple

```php
// Recherche fulltext sur une colonne traduite
Post::searchT('title', 'Laravel')->get();

// Équivalent à whereLikeT avec %...%
Post::searchT('title', 'Laravel')->get();
// WHERE title LIKE '%Laravel%'

// Recherche smart (détecte si traduisible)
Post::searchSmart('title', 'Laravel')->get();

// Recherche stricte (sans fallback)
Post::searchStrictT('title', 'Laravel', 'en')->get();
```

#### Recherche multi-colonnes

```php
// Recherche dans PLUSIEURS colonnes traduites (OR)
Post::searchAnyT(['title', 'content'], 'Laravel')->get();

// Version Smart
Post::searchAnySmart(['title', 'content'], 'Laravel')->get();

// Version Stricte
Post::searchAnyStrictT(['title', 'content'], 'Laravel', 'en')->get();
```

#### Recherche avec WHERE ANY / ALL

```php
// WHERE ANY : au moins UNE des colonnes doit correspondre
Post::whereAnyT(['title', 'content'], 'LIKE', '%Laravel%')->get();

// WHERE ALL : TOUTES les colonnes doivent correspondre
Post::whereAllT(['title', 'content'], 'LIKE', '%PHP%')->get();

// Variantes Smart
Post::whereAnySmart(['title', 'content'], 'Hello')->get();
Post::whereAllSmart(['title', 'content'], 'Test')->get();

// Variantes Strictes
Post::whereAnyStrictT(['title', 'content'], 'Hello', locale: 'en')->get();
Post::whereAllStrictT(['title', 'content'], 'Test', locale: 'fr')->get();
```

### Configuration des scopes

> Les options `forLocale()`, `withFallbacks()` et `withoutFallbacks()` sont attachées à la requête et transmises aux sous-requêtes des scopes composés (`whereAnyT`, `searchAnySmart`...). Elles s'appliquent aux scopes appelés **après** elles.

#### Forcer une locale pour une requête

```php
// Utiliser une locale spécifique pour toute la requête
Post::forLocale('en', function($query) {
    $query->whereT('title', 'Hello')
          ->orderByT('title');
})->get();

// Ou sans callback (permanent pour cette requête)
Post::forLocale('en')
    ->whereT('title', 'Hello')
    ->get();

// Avec reset automatique
Post::forLocale('en', function($query) {
    $query->whereT('title', 'Hello');
}, reset: true)->get();
```

#### Désactiver les fallbacks pour une requête

```php
// Désactiver temporairement les fallbacks
Post::withoutFallbacks(function($query) {
    $query->whereT('title', 'Hello')
          ->orderByT('title');
})->get();

// Ou sans callback
Post::withoutFallbacks()
    ->whereT('title', 'Hello')
    ->get();
```

#### Activer les fallbacks pour une requête

```php
// Forcer les fallbacks (même si désactivés dans la config)
Post::withFallbacks(function($query) {
    $query->whereT('title', 'Hello');
})->get();

// Avec des locales de fallback personnalisées
Post::withFallbacks(['es', 'fr'], function($query) {
    $query->whereT('title', 'Hello');
})->get();
```

---

## 🔄 Migration des données existantes

Si vous avez déjà des données dans vos tables principales et que vous souhaitez les migrer vers les tables de traductions :

```bash
# Migrer un modèle spécifique
php artisan translations:migrate Post

# Migrer tous les modèles utilisant HasTranslations
php artisan translations:migrate --all

# Spécifier la locale cible
php artisan translations:migrate Post --locale=fr

# Forcer sans confirmation
php artisan translations:migrate Post --force

# Taille des lots (défaut : 500)
php artisan translations:migrate Post --chunk=1000

# Combiner les options
php artisan translations:migrate --all --locale=en --force
```

**Comment ça fonctionne :**

1. La commande lit toutes les lignes de la table principale (par lots, y compris les lignes soft-deleted)
2. Pour chaque ligne, elle crée une traduction dans la locale spécifiée
3. Les valeurs sont copiées depuis les colonnes traduisibles
4. Utilise `updateOrInsert` pour éviter les doublons si relancée

**Exemple :**

```bash
# Vous avez une table 'posts' avec title, content
# Vous voulez migrer vers 'post_translations'
php artisan translations:migrate Post --locale=fr
```

**Note :** Après la migration, vous pouvez supprimer les colonnes traduisibles de la table principale si vous le souhaitez.

---

## ⌨️ Commandes Artisan

| Commande                             | Utilité                                                    |
| ------------------------------------ | ---------------------------------------------------------- |
| `make:translation-migration {model}` | Génère la migration (clé BigInt/UUID/ULID/texte, colonnes nullables). `--force` : sans confirmation. |
| `make:translation-migration --all`   | Génère les migrations pour tous les modèles traduisibles.  |
| `make:translation-model {model}`     | Génère le modèle de traduction Eloquent. `--force` : écrase l'existant. |
| `make:translation-model --all`       | Génère les modèles pour tous les modèles traduisibles.     |
| `translations:migrate {model}`       | Migre les données existantes vers la table de traductions. |
| `translations:migrate --all`         | Migre toutes les données de tous les modèles traduisibles. |
| `db-translatable:info`               | Affiche l'état de santé et la config du package.           |

---

## 🔀 Fallbacks et cascade

Le package supporte un système de fallback sophistiqué pour gérer les traductions manquantes.

### Configuration des fallbacks

```php
// Fallbacks globaux (array ou string)
'fallback' => ['en', 'fr'],

// Fallbacks spécifiques par langue
'map_fallbacks' => [
    'en' => ['fr'],          // Si 'en' manque, chercher en 'fr'
    'es' => ['it', 'fr'],    // Si 'es' manque, chercher en 'it', puis 'fr'
    'de' => 'en',            // Si 'de' manque, chercher en 'en'
],
```

### Utilisation

```php
// Avec la configuration ci-dessus :
db_translatable()->setCurrentLocale('es');

// Si la traduction 'es' n'existe pas :
// 1. Cherche en 'it' (map_fallbacks['es'][0])
// 2. Si absent, cherche en 'fr' (map_fallbacks['es'][1])
// 3. Si absent, cherche en 'en' (fallback[0])
// 4. Si absent, cherche en 'fr' (fallback[1])
echo $post->title;
```

### Contrôler les fallbacks par mode

```php
'use_fallback' => [
    'auto' => true,      // $model->title
    'forced' => false,   // $model->useLocale('en')->title
    'explicit' => false, // $model->translation('en')->title
],
```

**Exemple :**

```php
// AUTO : utilise les fallbacks
$post->title;  // Cherche en 'es', puis fallbacks

// FORCED : pas de fallbacks (configuration ci-dessus)
$post->useLocale('es')->title;  // Uniquement 'es', retourne null si absent

// EXPLICIT : pas de fallbacks
$post->translation('es')->title;  // Uniquement 'es'
```

### Mode strict

```php
// Lever une exception si la traduction est manquante
'strict' => true,

// Utilisation
$post->title;  // MissingTranslationException (extends RuntimeException) si manquant
```

### Exceptions

| Exception                                              | Quand                                                              |
| ------------------------------------------------------ | ------------------------------------------------------------------ |
| `DbTranslatable\Exceptions\LocaleNotAllowedException`   | Locale absente de `allowed` (étend `InvalidArgumentException`).    |
| `DbTranslatable\Exceptions\MissingTranslationException` | Traduction manquante en mode strict (étend `RuntimeException`).    |
| `DbTranslatable\Exceptions\LocaleNotWritableException`  | Écriture refusée par `prevent_writing_unknown_locale`.             |

---

## 🗄️ Gestion du cache

Le package utilise le cache Laravel pour améliorer les performances.

### Configuration

```php
'cache' => [
    'enabled' => true,              // Activer/désactiver
    'store' => null,                // Store (null = défaut)
    'prefix' => 'db-translatable',  // Préfixe des clés
    'ttl' => 3600,                  // Durée de vie (secondes)
],
```

### Invalidation automatique

Le cache est automatiquement invalidé lors de :

- Sauvegarde du modèle
- Suppression du modèle
- Suppression de traductions

Le cache n'est utilisé que lorsque les traductions ne sont pas déjà chargées (autoload désactivé, ou requête sans `with`). Les clés incluent la connexion, la table et la clé primaire. Une modification directe d'un modèle de traduction (`PostTranslation::query()->update(...)`) n'invalide pas le cache : passez par le modèle parent ou appelez `forget()`.

### Invalidation manuelle

```php
// Via le service
app(\DbTranslatable\Support\TranslationCache::class)->forget($post);

// Ou forcer le rechargement
$post->loadMissing($post->getTranslationsRelationName());
```

---

## 💡 Cas d'usage avancés

### Formulaire multi-langues

```php
// Vue : afficher toutes les traductions
$translations = $post->getTranslations();

foreach ($translations as $locale => $data) {
    echo "<h3>$locale</h3>";
    echo "<input name='title[$locale]' value='{$data['title']}'>";
    echo "<textarea name='content[$locale]'>{$data['content']}</textarea>";
}

// Controller : sauvegarder
foreach ($request->input('title') as $locale => $title) {
    $post->translation($locale)->title = $title;
    $post->translation($locale)->content = $request->input("content.$locale");
}
$post->save();
```

### API REST multilingue

```php
// Endpoint : GET /api/posts/{id}?locale=fr
public function show(Post $post, Request $request)
{
    $locale = $request->input('locale', config('app.locale'));

    return [
        'id' => $post->id,
        'slug' => $post->slug,
        'title' => $post->translation($locale)->title,
        'content' => $post->translation($locale)->content,
        'created_at' => $post->created_at,
    ];
}

// Ou avec toutes les traductions
public function show(Post $post)
{
    return [
        'id' => $post->id,
        'slug' => $post->slug,
        'translations' => $post->getTranslations(),
        'available_locales' => $post->available_locales,
    ];
}
```

### Migration progressive

```php
// Étape 1 : Ajouter le trait et la propriété $translatable
class Post extends Model
{
    use HasTranslations;

    protected array $translatable = ['title', 'content'];
}

// Étape 2 : Créer la table de traductions
php artisan make:translation-migration Post
php artisan migrate

// Étape 3 : Migrer les données existantes
php artisan translations:migrate Post --locale=fr

// Étape 4 : (Optionnel) Supprimer les colonnes de la table principale
Schema::table('posts', function (Blueprint $table) {
    $table->dropColumn(['title', 'content']);
});
```

### Recherche multi-critères

```php
// Recherche complexe avec colonnes traduites et non traduites
$posts = Post::whereSmart('title', 'LIKE', '%Laravel%')
    ->whereSmart('status', 'published')
    ->whereBetweenSmart('created_at', [$start, $end])
    ->whereNotNullSmart('content')
    ->orderBySmart('title', 'asc')
    ->paginate(20);
```

### Export de données

```php
// Exporter toutes les traductions en CSV
$posts = Post::with('translations')->get();

$csv = [];
foreach ($posts as $post) {
    foreach ($post->getTranslations() as $locale => $data) {
        $csv[] = [
            'id' => $post->id,
            'locale' => $locale,
            'title' => $data['title'],
            'content' => $data['content'],
        ];
    }
}
```

### Localisation dynamique par utilisateur

```php
// Middleware
class SetUserLocale
{
    public function handle($request, Closure $next)
    {
        if (auth()->check()) {
            $locale = auth()->user()->preferred_locale ?? 'fr';
            db_translatable()->setCurrentLocale($locale);
        }

        return $next($request);
    }
}

// Utilisation
$post->title;  // Utilise automatiquement la locale de l'utilisateur
```

---

## ✅ Bonnes pratiques

### 1. Définir explicitement les champs traduisibles

```php
// ✅ BON
protected array $translatable = ['title', 'content', 'description'];

// ❌ MAUVAIS
// Tout mettre sans réfléchir
```

### 2. Utiliser les scopes Smart pour les requêtes mixtes

```php
// ✅ BON : détection automatique
Post::whereSmart('title', 'LIKE', '%Laravel%')
    ->whereSmart('status', 'published')
    ->get();

// ❌ MOINS BON : spécifier manuellement
Post::whereT('title', 'LIKE', '%Laravel%')
    ->where('status', 'published')
    ->get();
```

### 3. Eager loading des traductions

Avec `'eloquent.autoload' => true` (défaut), les traductions sont chargées en une seule requête pour tout le lot de modèles (scope global `db-translatable.autoload`). Sans autoload, chargez-les explicitement :

```php
// ✅ BON : 2 requêtes au total
$posts = Post::with('translations')->get();

// Désactiver ponctuellement le chargement automatique
Post::withoutGlobalScope('db-translatable.autoload')->pluck('slug');
```

### 4. Utiliser withLocale pour les modifications groupées

```php
// ✅ BON
$post->withLocale('en', function ($model) {
    $model->title = 'Title';
    $model->content = 'Content';
});

// ❌ MOINS BON
$post->useLocale('en');
$post->title = 'Title';
$post->content = 'Content';
$post->resetLocale();  // Oubli fréquent !
```

### 5. Configurer les fallbacks intelligemment

```php
// ✅ BON : fallbacks logiques
'map_fallbacks' => [
    'en-GB' => ['en', 'fr'],
    'fr-CA' => ['fr', 'en'],
],

// ❌ MAUVAIS : boucles infinies
'map_fallbacks' => [
    'en' => ['fr'],
    'fr' => ['en'],  // Boucle !
],
```

### 6. Valider les locales en écriture

```php
// Configuration
'allowed' => ['fr', 'en', 'es'],
'allow_unknown' => false,
'prevent_writing_unknown_locale' => true,

// Utilisation
try {
    $post->translation('de')->title = 'Test';  // Exception
} catch (InvalidArgumentException $e) {
    // Locale non autorisée
}
```

### 7. Utiliser les scopes de vérification

```php
// ✅ BON : vérifier avant d'afficher
$posts = Post::hasTranslation('fr')
    ->whereTranslationComplete('fr')
    ->get();

// ❌ MAUVAIS : afficher et espérer
$posts = Post::all();
foreach ($posts as $post) {
    echo $post->title ?? 'N/A';  // Beaucoup de 'N/A'
}
```

---

## 🧪 Tests

Le package utilise **Pest** + **Orchestra Testbench** :

```bash
composer test     # tests (Pest)
composer lint     # vérification du style (Pint)
composer format   # correction du style (Pint)
```

### Tester vos modèles

```php
use Tests\TestCase;

class PostTranslationTest extends TestCase
{
    /** @test */
    public function it_can_save_translations()
    {
        $post = Post::create(['slug' => 'test']);

        $post->translation('fr')->title = 'Titre FR';
        $post->translation('en')->title = 'Title EN';
        $post->save();


        $this->assertEquals('Titre FR', $post->translation('fr')->title);
        $this->assertEquals('Title EN', $post->translation('en')->title);
    }

    /** @test */
    public function it_uses_fallbacks()
    {
        config(['db-translatable.locale.fallback' => ['en', 'fr']]);

        $post = Post::create(['slug' => 'test']);
        $post->translation('en')->title = 'English Title';
        $post->save();

        db_translatable()->setCurrentLocale('de');

        // Doit retourner la version anglaise (fallback)
        $this->assertEquals('English Title', $post->title);
    }
}
```

---

## 📄 Licence

Licence MIT. Développé par [Boule Luciole](mailto:bouleluciole@gmail.com).

---

## 🤝 Contribution

Les contributions sont les bienvenues ! Voir [CONTRIBUTING.md](CONTRIBUTING.md).

---

## 📚 Ressources supplémentaires

- [Documentation Laravel](https://laravel.com/docs)
- [Eloquent Relationships](https://laravel.com/docs/eloquent-relationships)
- [Query Scopes](https://laravel.com/docs/eloquent#query-scopes)

---

**DB-Translatable** - Une solution professionnelle pour gérer les traductions dans Laravel. 🚀
