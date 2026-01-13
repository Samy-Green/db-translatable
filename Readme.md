/\*\*

- Ce fichier contient le contenu Markdown du README pour le package DB-Translatable.
- Utile pour l'affichage dynamique dans une interface ou un outil de documentation.
  \*/

export const readmeMarkdown = `# DB-Translatable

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
    'tables' => [
        'suffix' => '_translations', // Nom de table : posts -> post_translations
        'locale_column' => 'locale',  // Nom de la colonne de langue
        'foreign_key' => null,        // Auto-calculé (ex: post_id) si null
    ],
    'locale' => [
        'fallback' => 'en',           // Langue de secours
        'use_fallback' => true,       // Utiliser le fallback si trad manquante
        'strict' => false,            // Si true, lance une exception si trad manquante
    ],
    'eloquent' => [
        'autoload' => true,           // Eager-load automatique des traductions
        'dynamic_access' => true,     // $model->title accède directement à la trad
    ],
    'cache' => [
        'enabled' => true,            // Cache de requêtes activé
        'ttl' => 3600,                // Durée de vie du cache (secondes)
    ]
];
```

## 📖 Utilisation Standard

### 1. Préparer le modèle parent

Ajoutez le trait `HasTranslations` et listez les attributs à déporter dans la table de traduction via la propriété `$translatable`.

```php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use DbTranslatable\Concerns\HasTranslations;

class Post extends Model
{
    use HasTranslations;

    // Ces colonnes seront gérées dans la table 'post_translations'
    public array $translatable = ['title', 'content', 'slug'];
}
```

### 2. Générer l'infrastructure automatiquement

Le package analyse votre modèle pour créer les fichiers nécessaires avec les bons types d'identifiants (BigInt, UUID, ULID).

**Générer la migration :**

```bash
php artisan make:translation-migration Post
```

**Générer le modèle de traduction :**

```bash
php artisan make:translation-model Post
```

## 🔍 Scopes de recherche (Querying)

Rechercher dans les traductions devient aussi simple qu'une requête classique grâce aux "Smart Scopes".

```php
// Rechercher par titre traduit (locale actuelle)
$posts = Post::whereT('title', 'Bonjour')->get();

// Utilisation du "Smart Scope"
// (détecte automatiquement si la colonne est dans la table principale ou de traduction)
$posts = Post::whereSmart('title', 'LIKE', '%Laravel%')
             ->whereSmart('status', 'published')
             ->get();

// Ordonner par une colonne traduite
$posts = Post::orderByT('title', 'desc')->get();
```

## 💾 Manipulation des données

### Création et Mise à jour

```php
$post = Post::create(['status' => 'active']);

// Accès direct via la locale courante de l'application
$post->title = "Mon Titre";
$post->save();

// Remplissage explicite pour une langue donnée
$post->translateOrNew('en')->fill([
    'title' => 'My Title',
    'content' => 'Description here'
]);
$post->save();
```

### Suppression

```php
// Supprimer une traduction spécifique
$post->deleteTranslation('fr');

// Supprimer toutes les langues sauf certaines
$post->deleteTranslationsExcept(['fr', 'en']);

// Suppression du modèle parent
$post->delete(); // Les traductions sont supprimées en cascade (onDelete cascade)
```

## ⌨️ Commandes Artisan disponibles

| Commande                             | Utilité                                               |
| ------------------------------------ | ----------------------------------------------------- |
| `make:translation-migration {model}` | Génère la migration SQL optimisée (BigInt/UUID/ULID). |
| `make:translation-model {model}`     | Génère le modèle de traduction Eloquent.              |
| `db-translatable:info`               | Affiche l'état de santé et la config du package.      |

## 🛡️ Qualité et Conventions

- **Typage strict** : Les migrations générées respectent le type de clé (`getKeyType`) du modèle parent.
- **Intégrité** : Contraintes `UNIQUE` sur le couple `(foreign_key, locale)`.
- **Performance** : Support natif du cache et de l'Eager Loading pour éviter le problème N+1.
- **Conventions** : Tout est forcé en `snake_case` et `lowercase` pour une base de données propre.

## 🧪 Tests

Le package utilise **Pest** et **Orchestra Testbench**. Pour lancer les tests :

```bash
composer test
```

Licence MIT. Développé par [Boule Luciole](mailto:bouleluciole@gmail.com).
`;
