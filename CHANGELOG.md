# Changelog

Toutes les évolutions notables du package sont documentées ici.
Le format suit [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/) et le projet respecte le [versionnage sémantique](https://semver.org/lang/fr/).

## [Non publié]

## [1.0.0] - 2026-12-08

Première version majeure. Voir [UPGRADE.md](UPGRADE.md) pour migrer depuis 0.x.

### Sécurité

- **Injection SQL** : `orderByStrictT()`, `groupByStrictT()` et `orderByT()` inséraient la locale (et `orderByStrictT()` la direction de tri) directement dans le SQL. Une locale provenant d'un cookie ou de la session pouvait donc injecter du SQL. Toutes les valeurs passent désormais par des bindings, les identifiants par la grammaire de la connexion, et la direction de tri est validée par Eloquent.
- Une locale lue depuis la session ou un cookie mais absente de `locale.allowed` est désormais ignorée (repli sur la locale par défaut) au lieu d'être utilisée telle quelle.

### Corrigé

- **Colonnes prises pour des fonctions** : une colonne traduite nommée comme une fonction PHP (`date`, `key`, `link`, `max`, `time`...) était exécutée comme un callable par les scopes au lieu d'être filtrée. Seules les closures (et callables non textuels) sont désormais traitées comme des callbacks.
- **Clé primaire codée en dur** : les sous-requêtes des scopes utilisaient `{table}.id`. Elles utilisent maintenant la clé primaire réelle du modèle (`getQualifiedKeyName()`).
- **N+1 à l'autoload** : le chargement automatique faisait un `loadMissing()` par modèle récupéré (une requête par enregistrement). Il passe par un scope global `with()` : une seule requête par lot.
- **`replicate()`** partageait les instances de traduction de l'original : modifier la copie modifiait l'original. Les traductions sont maintenant dupliquées.
- **Cache** : un modèle non persisté utilisait une clé de cache commune (`prefix:Post:`) ; deux modèles homonymes de namespaces différents partageaient leurs clés ; avec un store non sérialisé (`array`), une modification non sauvegardée altérait la valeur en cache. Corrigé (clé = connexion + table + clé primaire, copies des modèles, aucun cache pour les modèles non persistés).
- Sauvegarder un modèle sans toucher à ses traductions déclenchait un chargement inutile des traductions. Aucune requête n'est faite désormais.
- La transaction de sauvegarde des traductions utilisait la connexion par défaut au lieu de celle du modèle de traduction.
- `getTranslationOrNew()` et l'écriture d'un attribut exigeaient que la colonne de locale soit `fillable` sur le modèle de traduction.
- `whereT('title', '!=', null)` cherchait la valeur `'!='` au lieu de produire `IS NOT NULL`.
- `orWhereNotBetweenT()` utilisait `whereHas` au lieu de la traduction « gagnante » comme les autres scopes.
- `forLocale()` n'était pas transmis aux sous-requêtes imbriquées (`whereAnyT`, `searchAnySmart`...) ni pris en compte par les scopes `Strict`.
- L'état des scopes (`forLocale`, `withFallbacks`...) était stocké dans des propriétés dynamiques du Builder, dépréciées depuis PHP 8.2.
- `LocaleResolver::fallback()` plantait avec un tableau de replis vide.
- L'enum `TranslationReadMode` était déclaré dans le fichier de `LocaleResolver` : il n'était pas chargeable seul par l'autoloader PSR-4.
- La façade, le helper `db_translatable()` et le trait n'utilisaient pas la même instance de `LocaleResolver` (singleton enregistré sous la mauvaise clé).
- `deleteTranslation()`, `deleteTranslations()` et `deleteTranslationsExcept()` laissaient la relation chargée dans des états différents.
- Commandes : `--all` ignorait les sous-dossiers et attendait une seconde entre deux migrations ; la migration générée ne gérait pas les clés ULID ni les clés primaires non nommées `id`, rendait `title`/`name` obligatoires et ajoutait une colonne `deleted_at` incompatible avec l'index unique ; le modèle généré codait la colonne `locale` en dur ; `translations:migrate` ignorait les lignes soft-deleted et chargeait les traductions de chaque ligne.
- `tests/Pest.php` visait un dossier `Feature` inexistant.

### Ajouté

- Sérialisation : les attributs traduits sont ajoutés à `toArray()` / `toJson()` (option `eloquent.serialize_translations`, `$hidden`/`$visible` respectés, jamais d'exception en mode strict).
- Propriété de modèle `$translationForeignKey`.
- Méthodes `getTranslation()`, `hasDirtyTranslations()`, `TranslationProxy::model()`, `TranslationProxy::exists()`, `TranslationProxy::locale()` et `LocaleResolver::isAllowed()`.
- Exceptions typées : `LocaleNotAllowedException` (étend `InvalidArgumentException`), `MissingTranslationException` et `LocaleNotWritableException` (étendent `RuntimeException`).
- Options `--force` pour `make:translation-migration` / `make:translation-model` et `--chunk` pour `translations:migrate`.
- `db-translatable:info` affiche le driver, la locale courante, les replis, les locales autorisées, le mode strict et la sérialisation.
- Intégration continue GitHub Actions (PHP 8.2 à 8.4, Laravel 11 à 13), configuration Pint, `.editorconfig`, `.gitattributes`, `CONTRIBUTING.md`, `UPGRADE.md`.
- Fichier d'aide IDE régénéré : toutes les méthodes et tous les scopes (plus de 40 manquaient).

### Modifié

- Un paramètre `$locale` passé explicitement à un scope est prioritaire sur `forLocale()`.
- Les migrations générées ont toutes leurs colonnes traduites `nullable`, sans `softDeletes()`, avec une colonne de locale de 15 caractères.
- Code reformaté selon PSR-12 (indentation de 4 espaces).
- `composer.json` : dépendances `illuminate/*` explicites, suppression du champ `version`, métadonnées Packagist.

### Supprimé

- Modèles d'exemple `DbTranslatable\Models\Example` et `ExampleTranslation` (livrés par erreur dans `src/`).

## [0.2.4] et antérieures

Versions de développement initiales (0.0.0 à 0.2.4) : trait `HasTranslations`, scopes `T` / `StrictT` / `Smart`, drivers de locale (static, session, cookie), cache, commandes de génération et de migration, support de Laravel 13.

[1.0.0]: https://github.com/Samy-Green/db-translatable/compare/v0.2.3...v1.0.0
