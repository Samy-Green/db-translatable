# Guide de migration

## De 0.x vers 1.0

La plupart des applications n'ont rien à changer. Les points ci-dessous concernent des comportements modifiés.

### Impact élevé

**Sérialisation des attributs traduits.** `toArray()` / `toJson()` (et donc les réponses JSON) contiennent désormais les attributs traduits dans la locale courante. Si vos ressources API les ajoutaient déjà à la main, rien ne casse ; pour revenir à l'ancien comportement :

```php
// config/db-translatable.php
'eloquent' => [
    'serialize_translations' => false,
],
```

**`replicate()` duplique les traductions.** Auparavant, la copie partageait (à tort) les traductions de l'original. Si vous dupliquiez un modèle puis recréiez ses traductions à la main, supprimez cette étape pour éviter les doublons.

### Impact moyen

**Chargement automatique.** `eloquent.autoload` passe par un scope global nommé `db-translatable.autoload` (un `with()`), au lieu d'un `loadMissing()` à chaque modèle récupéré. Les traductions ne sont donc plus chargées pour des modèles obtenus hors requête (`Model::hydrate()`, `newFromBuilder()`) : elles le seront à la première lecture. Un `withoutGlobalScopes()` désactive aussi ce chargement.

**Priorité de la locale dans les scopes.** Un paramètre `$locale` explicite l'emporte maintenant sur `forLocale()` :

```php
// 0.x : cherchait en 'en' ; 1.0 : cherche en 'fr'
Post::forLocale('en')->whereT('title', 'Bonjour', null, 'fr');
```

Les scopes `Strict` respectent désormais `forLocale()` (ils l'ignoraient).

**Colonnes nommées comme des fonctions PHP.** `whereT('date', ...)`, `whereSmart('key', ...)`... filtrent désormais réellement la colonne. Si vous contourniez le bug en passant une closure, vous pouvez revenir à la forme simple.

**Locales non autorisées dans la session / les cookies.** Avec `locale.allowed` renseigné, une locale invalide reçue du client est ignorée (repli sur `locale.default`) au lieu d'être utilisée.

### Impact faible

- `LocaleResolver::fallback()` renvoie `?string` (null si aucun repli).
- Les exceptions sont typées : `LocaleNotAllowedException` étend toujours `InvalidArgumentException`, `MissingTranslationException` et `LocaleNotWritableException` étendent toujours `RuntimeException`. Les `catch` existants continuent de fonctionner ; seuls les tests sur le texte exact des messages peuvent être à ajuster.
- `getLocaleColumn()` et `getTranslationsRelationName()` sont publiques.
- Les méthodes internes `getTranslatedAttributeValue()` et `setTranslatedAttributeValue()` sont supprimées : utilisez `getTranslatedAttribute()` et `setTranslatedAttributeForLocale()`.
- Les modèles d'exemple `DbTranslatable\Models\Example` et `ExampleTranslation` sont supprimés.
- Migrations générées : toutes les colonnes traduites sont `nullable` et la colonne `deleted_at` n'est plus ajoutée. Les migrations déjà générées ne sont pas concernées.
- `db-translatable:info` affiche plus de lignes (le tableau est plus large).
