DB-Translatable

**DB-Translatable** est une solution robuste et performante pour gérer les traductions de vos modèles Eloquent dans des tables dédiées. Contrairement au stockage JSON, cette approche permet des recherches SQL natives, un typage strict et une intégrité référentielle totale.

Le package respecte strictement les conventions **snake_case** et **lowercase** pour une compatibilité parfaite avec les outils comme Prisma ou les standards de bases de données modernes.

## 🚀 Installation

1. **Installer via Composer** :

   ```bash
   composer require bouleluciole/db-translatable
   ```

2. **Publier la configuration** :
   ```bash
   php artisan vendor:publish --tag=db-translatable-config
   ```

> **Note :** Le package utilise le _Laravel Auto-Discovery_. Le Service Provider est enregistré automatiquement via les métadonnées du `composer.json`.

## ⚙️ Configuration

Le fichier `config/db-translatable.php` centralise le comportement du package :

```php
return [

  /*
    |--------------------------------------------------------------------------
    | Tables naming convention
    |--------------------------------------------------------------------------
    */
  'tables' => [
    'prefix' => '', //Préfixe ajouté avant le nom de la table principale.
    'suffix' => '_translations', //Suffixe ajouté après le nom de la table principale.
    'foreign_key' => null, //Nom de la colonne de clé étrangère (null = modèle_singular_id).
  ],

  /*
    |--------------------------------------------------------------------------
    | Locale handling
    |--------------------------------------------------------------------------
    */
  'locale' => [
    'driver' => 'cookie',// Méthode pour résoudre la locale courante ('session', 'cookie', 'static').
    'default' => config('app.locale', 'fr'),

    /*
    | Configuration spécifique aux drivers
    */
    'drivers' => [

      'session' => [
        'key' => 'translatable.locale', // Nom de la clé de session
      ],

      'cookie' => [
        'key'    => 'translatable_locale', // Nom du cookie
        'minutes' => 60 * 24 * 365, // 1 an
      ],

      'static' => [
        'value' => config('app.locale', 'fr'), // Valeur statique
      ],
    ],

    'fallback' => config('app.fallback_locale', 'fr'),

    'use_fallback' => [
      'auto' => true,      // $model->title
      'forced' => false,   // $model->useLocale('en')
      'explicit' => false, // $model->translation('en')
    ],

    'strict' => false, // Lance une exception si la traduction est manquante

    'allowed' => null, // Liste des locales autorisées (null = toutes)

    'allow_unknown' => false, // Permet d'écrire des locales non listées dans 'allowed'

    'missing_value' => null, // Valeur retournée si la traduction est manquante

    'prevent_writing_unknown_locale' => false, // Empêche l'écriture si la locale n'est pas autorisée
  ],

  /*
    |--------------------------------------------------------------------------
    | Cache configuration
    |--------------------------------------------------------------------------
    */
  'cache' => [
    'enabled' => true, // Activer le cache des traductions
    'store' => null, // null = valeur par défaut de l'application
    'prefix' => 'db-translatable', // Préfixe des clés de cache
    'ttl' => 3600, // en secondes
  ],

  /*
    |--------------------------------------------------------------------------
    | Eloquent behavior
    |--------------------------------------------------------------------------
    */
  'eloquent' => [
    'autoload' => true, // Eager load des traductions
    'relation' => 'translations', // Nom de la relation
    'dynamic_access' => true, // Accès direct via $model->attribute
  ],
];

```

🌍 Gestion de la langue

Le package permet de définir la langue de manière persistante ou temporaire via le LocaleResolver.
Utilisation du Helper

Le helper db_translatable() est le moyen le plus rapide d'interagir avec la configuration.

```php
// Définir la langue (sera stockée en cookie/session selon le driver)
db_translatable()->setCurrentLocale('en');

// Récupérer la langue active
echo db_translatable()->current();

```

Utilisation de la Facade

```php
use DbTranslatable\Facades\LocaleResolver;

LocaleResolver::setCurrentLocale('es');

echo LocaleResolver::current();
```

## 📖 Utilisation Standard

### 1. Préparer le modèle parent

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

### 2. Générer l'infrastructure automatiquement

```bash
php artisan make:translation-migration Post
php artisan make:translation-model Post
```

### 3. Manipulation des données

#### Accès direct via locale courante

```php
$post = Post::create(['slug' => 'mon-post']);
$post->title = 'Titre FR';
$post->save();

echo $post->title; // Retourne la valeur dans la locale courante
```

#### Forcer une locale temporairement

```php
$post->withLocale('en', function($m) {
    $m->title = 'Hello';
});
```

#### Accès explicite via TranslationProxy

```php
echo $post->translation('fr')->title; // Lecture
$post->translation('en')->title = 'Hello'; // Écriture
```

### 4. Suppression

```php
$post->deleteTranslation('fr');            // Supprimer une langue
$post->deleteTranslationsExcept(['fr']); // Supprimer toutes sauf certaines
$post->delete(); // Supprime le modèle et ses traductions
```

### 5. Informations et utilitaires

```php
$post->getTranslations('title');   // Retourne ['fr' => 'Titre FR', 'en' => 'My Title']
$post->getAvailableLocales(); // ['fr','en']
$post->hasLocale('en');           // true/false
$post->useLocale('en'); // Force temporairement la locale
$post->resetLocale(); // Réinitialise la locale forcée
```

## 🔍 Smart Scopes

```php
// Rechercher par colonne traduite
Post::whereT('title', 'Bonjour')->get();

// Smart scope détectant tables principales et traductions
Post::whereSmart('title','LIKE','%Laravel%')
->whereSmart('status','published')
->get();

// Ordonner par colonne traduite
Post::orderByT('title','desc')->get();
```

## ⌨️ Commandes Artisan disponibles

| Commande                             | Utilité                                               |
| ------------------------------------ | ----------------------------------------------------- |
| `make:translation-migration {model}` | Génère la migration SQL optimisée (BigInt/UUID/ULID). |
| `make:translation-model {model}`     | Génère le modèle de traduction Eloquent.              |
| `db-translatable:info`               | Affiche l'état de santé et la config du package.      |

## 🛡️ Qualité et Conventions

- Typage strict et intégrité référentielle.
- Contrainte UNIQUE sur `(foreign_key, locale)`.
- Eager loading et cache pour éviter N+1.
- Conventions : snake_case + lowercase.

## 🧪 Tests

Le package utilise **Pest** + **Orchestra Testbench** :

```bash
composer test
```

Licence MIT. Développé par [Boule Luciole](mailto:bouleluciole@gmail.com).
