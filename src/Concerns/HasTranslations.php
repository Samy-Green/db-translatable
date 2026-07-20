<?php

namespace DbTranslatable\Concerns;

use DbTranslatable\Concerns\Scopes\HasTranslationScopes;
use DbTranslatable\Support\LocaleResolver;
use DbTranslatable\Support\TranslationCache;
use DbTranslatable\Support\TranslationProxy;
use DbTranslatable\Support\TranslationReadMode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;


/**
 * Trait pour gérer les traductions de modèles Eloquent
 * 
 * @property-read array $available_locales Liste des locales disponibles pour ce modèle
 * @property ?string $translationModel - Modèle de traduction
 * @property ?array $skippedGetters - Attributs à ignorer pour les getters
 * @property ?array $skippedSetters - Attributs à ignorer pour les setters
 * 
 * @method \Illuminate\Database\Eloquent\Relations\HasMany translations()
 * @method \DbTranslatable\Support\TranslationProxy translation(string $locale)
 * @method static useLocale(string $locale)
 * @method static resetLocale()
 * @method array getTranslations(?string $key = null)
 * @method array getAvailableLocales()
 * @method bool hasLocale(string $locale)
 * @method void deleteTranslation(string|array $locales)
 * @method void deleteTranslationsExcept(string|array $locales)
 * @method withLocale(string $locale, callable $callback)
 * 
 * @mixin \Illuminate\Database\Eloquent\Model
 */
trait HasTranslations
{
  use HasTranslationScopes;

  /**
   * Locale forcée uniquement pour cette instance.
   * Ne touche PAS à la config globale.
   */
  protected ?string $forcedLocale = null;

  /**
   * Boot du trait.
   * On enregistre ici tous les hooks Eloquent nécessaires.
   */
  public static function bootHasTranslations(): void
  {
    /**
     * Autoload des traductions après récupération du modèle
     */
    static::retrieved(function (Model $model) {
      if (config('db-translatable.eloquent.autoload')) {
        $model->loadMissing($model->getTranslationsRelationName());
      }
    });

    /**
     * Après sauvegarde du modèle principal,
     * on persiste les traductions en base.
     */
    static::saved(function (Model $model) {
      $model->saveTranslations();
      $model->translationCache()->forget($model);
    });


    static::deleted(function (Model $model) {
      $model->translationCache()->forget($model);
    });


    /**
     * Suppression des traductions associées
     * (si pas de cascade DB)
     */
    static::deleting(function (Model $model) {

      /**
       * Si le modèle utilise les SoftDeletes
       * et que ce n'est PAS un force delete,
       * on ne touche pas aux traductions.
       */
      if (
        in_array(SoftDeletes::class, class_uses_recursive($model)) &&
        ! $model->isForceDeleting()
      ) {
        return;
      }

      /**
       * Force delete ou modèle sans SoftDeletes :
       * on supprime les traductions
       */
      $model->_deleteTranslations();
      $model->translationCache()->forget($model);
    });
  }


  /**
   * Relation de traduction par défaut.
   * Peut être surchargée dans le modèle.
   */
  public function translations(): HasMany
  {
    return $this->hasMany(
      $this->getTranslationModelClass(),
      $this->getTranslationForeignKey()
    );
  }

  protected function getLoadedTranslations(): Collection
  {
    $relation = $this->getTranslationsRelationName();

    // 1️⃣ Déjà chargé via Eloquent → priorité absolue
    if ($this->relationLoaded($relation)) {
      return $this->getRelation($relation);
    }

    // 2️⃣ Cache applicatif
    $translations = $this->translationCache()->remember(
      $this,
      fn() => $this->translations()->get()
    );

    // 3️⃣ Synchronisation avec Eloquent
    $this->setRelation($relation, $translations);

    return $translations;
  }



  /**
   * Sauvegarde des traductions associées au modèle.
   */
  protected function saveTranslations(): void
  {
    $relation = $this->getTranslationsRelationName();

    /** @var Collection|null $translations */
    $translations = $this->getRelationValue($relation);

    if (! $translations || $translations->isEmpty()) {
      return;
    }

    DB::transaction(function () use ($translations) {
      foreach ($translations as $translation) {

        /**
         * On rattache automatiquement la clé étrangère
         * si elle n'est pas encore définie.
         */
        if (! $translation->getAttribute($this->getTranslationForeignKey())) {
          $translation->setAttribute(
            $this->getTranslationForeignKey(),
            $this->getKey()
          );
        }

        /**
         * On sauvegarde uniquement si nécessaire
         * (nouveau modèle ou données modifiées).
         */
        if (! $translation->exists || $translation->isDirty()) {
          $translation->save();
        }
      }
    });
  }

  /**
   * Récupère la traduction pour une locale ou en crée une nouvelle instance.
   */
  /**
   * Récupère la traduction pour une locale ou en crée une nouvelle instance.
   */
  public function getTranslationOrNew(string $locale): Model
  {
    // 1. Chercher dans les traductions déjà chargées
    $translation = $this->translations->firstWhere($this->getLocaleColumn(), $locale);

    if (!$translation) {
      // 2. Créer une nouvelle instance avec la locale et la clé étrangère pré-remplies
      $translation = $this->translations()->getRelated()->newInstance([
        $this->getLocaleColumn() => $locale,
        $this->getTranslationForeignKey() => $this->getAttribute($this->getKeyName()),
      ]);

      // 3. 🛑 CORRECTIF : Assurer que la relation est initialisée et pousser le nouveau modèle dedans
      $relationName = $this->getTranslationsRelationName();

      $translations = $this->getRelationValue($relationName)
        ?? $this->setRelation($relationName, collect())->getRelation($relationName);

      $translations->push($translation);
    }

    return $translation;
  }

  /**
   * Supprime les traductions associées au modèle.
   */
  /**
   * Supprime toutes les traductions associées au modèle.
   * Gère le forceDelete si le modèle de traduction utilise les SoftDeletes.
   */
  protected function _deleteTranslations(): void
  {
    $relation = $this->getTranslationsRelationName();
    $isSoftDeleting = in_array(
      SoftDeletes::class,
      class_uses_recursive($this->getTranslationModelClass())
    );

    /**
     * Si la relation est chargée, on traite les instances une par une
     */
    if ($this->relationLoaded($relation)) {
      foreach ($this->getRelation($relation) as $translation) {
        $isSoftDeleting ? $translation->forceDelete() : $translation->delete();
      }
      return;
    }

    /**
     * Sinon, suppression directe en base (plus performant)
     */
    $query = $this->translations();
    $isSoftDeleting ? $query->forceDelete() : $query->delete();
  }

  /**
   * Supprime la traduction pour une langue spécifique.
   */
  /**
   * Supprime la traduction pour une ou plusieurs langues spécifiques.
   * @param string|array $locales
   */
  public function deleteTranslation(string|array $locales): void
  {
    $locales = (array) $locales;
    $isSoftDeleting = in_array(
      SoftDeletes::class,
      class_uses_recursive($this->getTranslationModelClass())
    );

    $query = $this->translations()->whereIn($this->getLocaleColumn(), $locales);

    // On applique le bon type de suppression
    $isSoftDeleting ? $query->forceDelete() : $query->delete();

    // Nettoyage mémoire et cache
    if ($this->relationLoaded($this->getTranslationsRelationName())) {
      $this->setRelation(
        $this->getTranslationsRelationName(),
        $this->translations->filter(fn($t) => !in_array($t->{$this->getLocaleColumn()}, $locales))
      );
    }

    $this->translationCache()->forget($this);
  }

  /**
   * Supprime toutes les langues sauf celles spécifiées.
   * @param string|array $locales
   */
  public function deleteTranslationsExcept(string|array $locales): void
  {
    $locales = (array) $locales;
    $isSoftDeleting = in_array(
      SoftDeletes::class,
      class_uses_recursive($this->getTranslationModelClass())
    );

    $query = $this->translations()->whereNotIn($this->getLocaleColumn(), $locales);

    $isSoftDeleting ? $query->forceDelete() : $query->delete();

    $this->translationCache()->forget($this);
    $this->unsetRelation($this->getTranslationsRelationName());
  }


  /**
   * Supprime plusieurs langues d'un coup.
   */
  public function deleteTranslations(array $locales): void
  {
    $isSoftDeleting = in_array(
      SoftDeletes::class,
      class_uses_recursive($this->getTranslationModelClass())
    );

    $query = $this->translations()->whereIn($this->getLocaleColumn(), $locales);

    $isSoftDeleting ? $query->forceDelete() : $query->delete();

    $this->translationCache()->forget($this);
    $this->unsetRelation($this->getTranslationsRelationName());
  }



  /**
   * Liste des attributs traduisibles.
   */
  public function getTranslatableAttributes(): array
  {
    return property_exists($this, 'translatable')
      ? (array) $this->translatable
      : [];
  }


  /**
   * Getter Eloquent surchargé pour les champs traduits.
   */
  public function getAttribute($key)
  {
    // 1. Vérification des exclusions spécifiques au getter
    if (in_array($key, $this->getSkippedGetters())) {
      return parent::getAttribute($key);
    }

    if (
      config('db-translatable.eloquent.dynamic_access') &&
      $this->isTranslatableAttribute($key)
    ) {
      return $this->getTranslatedAttributeValue($key);
    }

    return parent::getAttribute($key);
  }

  /**
   * Setter Eloquent surchargé pour les champs traduits.
   */
  public function setAttribute($key, $value)
  {
    // 1. Vérification des exclusions spécifiques au setter
    if (in_array($key, $this->getSkippedSetters())) {
      return parent::setAttribute($key, $value);
    }

    if ($this->isTranslatableAttribute($key)) {
      $this->setTranslatedAttributeValue($key, $value);
      return $this;
    }

    return parent::setAttribute($key, $value);
  }

  /**
   * Récupère les colonnes à ignorer pour la lecture.
   */
  protected function getSkippedGetters(): array
  {
    $defaults = (array) config('db-translatable.eloquent.skipped_getters', []);

    // On vérifie si la propriété existe sur le modèle (ex: protected $skippedGetters = [...])
    $modelSpecific = property_exists($this, 'skippedGetters') ? (array) $this->skippedGetters : [];

    return array_unique(array_merge($defaults, $modelSpecific));
  }

  /**
   * Récupère les colonnes à ignorer pour l'écriture.
   */
  protected function getSkippedSetters(): array
  {
    $defaults = (array) config('db-translatable.eloquent.skipped_setters', []);

    // On vérifie si la propriété existe sur le modèle (ex: protected $skippedSetters = [...])
    $modelSpecific = property_exists($this, 'skippedSetters') ? (array) $this->skippedSetters : [];

    return array_unique(array_merge($defaults, $modelSpecific));
  }

  /**
   * Vérifie si un attribut est traduisible.
   */
  public function isTranslatableAttribute(string $key): bool
  {
    return in_array($key, $this->getTranslatableAttributes(), true);
  }

  /**
   * Récupère la valeur traduite d'un attribut.
   */

  protected function getTranslatedAttributeValue(string $key)
  {
    return $this->getTranslatedAttribute($key);
  }


  public function getTranslatedAttribute(string $key)
  {
    $translations = $this->getLoadedTranslations();
    $resolver = $this->localeResolver();

    // 1. Tentative avec la locale courante ou forcée
    $locale = $this->resolveLocale();
    $translation = $translations->firstWhere($this->getLocaleColumn(), $locale);

    // 2. Si pas de traduction, on entame la cascade de fallbacks
    if (!$translation && $this->shouldUseFallback()) {
      $fallbackLocales = $resolver->fallbacksFor($locale);

      foreach ($fallbackLocales as $fallbackLocale) {
        $translation = $translations->firstWhere($this->getLocaleColumn(), $fallbackLocale);

        // Si on a trouvé une traduction pour cette langue de repli, on s'arrête
        if ($translation) {
          break;
        }
      }
    }

    // 3. Gestion de l'erreur stricte
    if (!$translation && $resolver->strict()) {
      throw new RuntimeException("Traduction manquante pour [$key] après épuisement des fallbacks.");
    }

    return $translation?->{$key} ?? $this->localeResolver()->getMissingValue();
  }

  /**
   * Helper interne pour vérifier si le mode fallback est activé
   */
  protected function shouldUseFallback(): bool
  {
    $resolver = $this->localeResolver();

    return ($this->forcedLocale === null && $resolver->useFallback(TranslationReadMode::AUTO)) ||
      ($this->forcedLocale !== null && $resolver->useFallback(TranslationReadMode::FORCED));
  }

  /**
   * Définit la valeur traduite d'un attribut
   * pour la locale courante.
   */
  protected function setTranslatedAttributeValue(string $key, $value): void
  {
    $locale = $this->resolveLocale();
    $this->assertLocaleAllowed($locale);
    $this->assertLocaleWritable($locale);

    $relation = $this->getTranslationsRelationName();

    $translations = $this->getRelationValue($relation)
      ?? $this->setRelation($relation, collect())->getRelation($relation);

    $translation = $translations->firstWhere(
      $this->getLocaleColumn(),
      $locale
    );

    if (! $translation) {
      $translation = $this->translations()->make([
        $this->getLocaleColumn() => $locale,
      ]);

      $translations->push($translation);
    }

    $translation->{$key} = $value;
  }

  /**
   * Classe du modèle de traduction.
   */
  public function getTranslationModelClass(): string
  {
    if (property_exists($this, 'translationModel')) {
      return $this->translationModel;
    }

    return get_class($this) . 'Translation';
  }

  /**
   * Nom de la clé étrangère dans la table de traduction.
   */
  public function getTranslationForeignKey(): string
  {
    return config('db-translatable.tables.foreign_key')
      ?? $this->getForeignKey();
  }

  /**
   * Nom de la relation de traduction.
   */
  protected function getTranslationsRelationName(): string
  {
    return config('db-translatable.eloquent.relation', 'translations');
  }

  /**
   * Nom de la colonne de locale.
   */
  protected function getLocaleColumn(): string
  {
    return config('db-translatable.tables.locale_column', 'locale');
  }



  protected function localeResolver(): LocaleResolver
  {

    return app(LocaleResolver::class);
  }

  /**
   * Détermine la locale réellement utilisée par le modèle.
   */
  protected function resolveLocale(): string
  {
    return $this->forcedLocale !== null
      ? $this->forcedLocale : $this->localeResolver()->current();
  }

  protected function translationCache(): TranslationCache
  {
    return app(TranslationCache::class);
  }


  /**
   * Vérifie si une locale est autorisée par la config.
   */
  protected function assertLocaleAllowed(string $locale): void
  {
    $allowed = config('db-translatable.locale.allowed');

    // Aucune restriction
    if (! $allowed) {
      return;
    }

    // Locale autorisée
    if (in_array($locale, $allowed, true)) {
      return;
    }

    // Locale inconnue acceptée
    if (config('db-translatable.locale.allow_unknown')) {
      return;
    }

    throw new \InvalidArgumentException(
      "La locale [$locale] n'est pas autorisée."
    );
  }

  protected function assertLocaleWritable(string $locale): void
  {
    if (! config('db-translatable.locale.prevent_writing_unknown_locale')) {
      return;
    }

    // Si la locale existe déjà en base, OK
    if ($this->hasLocale($locale)) {
      return;
    }

    throw new RuntimeException(
      "Écriture interdite pour la locale inconnue [$locale]"
    );
  }


  //=================================================================
  //                   API PUBLIQUE
  //=================================================================
  /**
   * Retourne toutes les locales disponibles pour cet enregistrement.
   *
   * @return array
   */
  public function getAvailableLocales(): array
  {
    $relation = $this->getTranslationsRelationName();

    $translations = $this->getRelationValue($relation)
      ?? $this->setRelation($relation, collect())->getRelation($relation);

    if (!$translations || $translations->isEmpty()) {
      // Charger depuis la DB si rien n'est chargé
      $translations = $this->getLoadedTranslations();
      $this->setRelation($relation, $translations);
    }

    return $translations->pluck($this->getLocaleColumn())->unique()->values()->all();
  }

  /**
   * Getter dynamique pour les propriétés Eloquent.
   * Permet d'accéder à available_locales comme un attribut normal.
   */
  public function getAvailableLocalesAttribute(): array
  {
    return $this->getAvailableLocales();
  }


  /**
   * Vérifie si une traduction existe pour la locale spécifiée.
   *
   * @param string $locale
   * @return bool
   */
  public function hasLocale(string $locale): bool
  {
    $relation = $this->getTranslationsRelationName();

    $translations = $this->getRelationValue($relation)
      ?? $this->setRelation($relation, collect())->getRelation($relation);

    if (!$translations || $translations->isEmpty()) {
      // Charger depuis la DB si rien n'est chargé
      $translations = $this->getLoadedTranslations();;
    }

    return $translations->pluck($this->getLocaleColumn())
      ->contains($locale);
  }


  /**
   * Force une locale pour ce modèle uniquement.
   *
   * Exemple :
   * $model->useLocale('en')->title;
   */
  public function useLocale(string $locale): static
  {
    $this->assertLocaleAllowed($locale);
    $this->forcedLocale = $locale;

    return $this;
  }

  /**
   * Réinitialise la locale forcée.
   */
  public function resetLocale(): static
  {
    $this->forcedLocale = null;

    return $this;
  }

  /**
   * Détermine la locale à utiliser pour la requête actuelle.
   */
  public function getLocaleToUse(): string
  {
    return $this->forcedLocale !== null ? $this->forcedLocale : $this->localeResolver()->current();
  }

  /**
   * Accès explicite à une traduction donnée.
   *
   * Exemple :
   * $model->translation('en')->title;
   */
  public function translation(string $locale): TranslationProxy
  {
    $this->assertLocaleAllowed($locale);

    return new TranslationProxy($this, $locale);
  }


  /**
   * Retourne la valeur traduite pour une locale donnée.
   * Retourne null (ou valeur configurée) si absente.
   */
  /**
   * @internal
   */

  public function getTranslatedAttributeForLocale(
    string $key,
    string $locale,
    bool|null $useFallback = null
  ) {
    if ($useFallback === null) {
      $useFallback = $this->localeResolver()->useFallback(TranslationReadMode::AUTO);
    }

    $this->assertLocaleAllowed($locale);
    $translations = $this->getLoadedTranslations();

    // 1. Langue demandée
    $translation = $translations->firstWhere($this->getLocaleColumn(), $locale);

    // 2. Cascade de fallbacks si demandé et absent
    if (!$translation && $useFallback) {
      $fallbacks = $this->localeResolver()->fallbacksFor($locale);
      foreach ($fallbacks as $fallbackLocale) {
        $translation = $translations->firstWhere($this->getLocaleColumn(), $fallbackLocale);
        if ($translation) break;
      }
    }

    if (!$translation && $this->localeResolver()->strict()) {
      throw new RuntimeException("Traduction [$locale] manquante (replis inclus)");
    }

    return $translation?->{$key} ?? $this->localeResolver()->getMissingValue();
  }

  /**
   * Définit la valeur traduite pour une locale donnée.
   * Crée la traduction si elle n'existe pas.
   */
  /**
   * @internal
   */

  public function setTranslatedAttributeForLocale(
    string $key,
    $value,
    string $locale
  ): void {
    $this->assertLocaleAllowed($locale);
    $this->assertLocaleWritable($locale);

    $relation = $this->getTranslationsRelationName();

    $translations = $this->getRelationValue($relation)
      ?? $this->setRelation($relation, collect())->getRelation($relation);

    $translation = $translations->firstWhere(
      $this->getLocaleColumn(),
      $locale
    );

    if (! $translation) {
      $translation = $this->translations()->make([
        $this->getLocaleColumn() => $locale,
      ]);

      $translations->push($translation);
    }

    $translation->{$key} = $value;
  }

  /**
   * Exécute un callback en forçant temporairement une locale sur le modèle.
   *
   * Cette méthode permet de travailler dans une langue donnée
   * sans modifier la configuration globale ni oublier de réinitialiser la locale.
   *
   * Exemple :
   * $model->withLocale('en', function ($m) {
   *     $m->title = 'Hello';
   *     $m->description = 'World';
   * });
   *
   * La locale précédente est automatiquement restaurée,
   * même si une exception est levée dans le callback.
   */
  public function withLocale(string $locale, callable $callback): static
  {
    /**
     * On sauvegarde la locale forcée actuelle (s'il y en a une),
     * afin de pouvoir la restaurer après l'exécution du callback.
     */
    $previous = $this->forcedLocale;

    /**
     * On force la nouvelle locale uniquement pour cette instance.
     */
    $this->useLocale($locale);

    try {
      /**
       * Exécution du callback avec le modèle courant.
       * Toutes les lectures/écritures traduites utiliseront
       * la locale forcée.
       */
      $callback($this);
    } finally {
      /**
       * IMPORTANT :
       * On restaure systématiquement la locale précédente,
       * même en cas d'exception (finally).
       */
      $this->forcedLocale = $previous;
    }

    /**
     * Permet le chaining fluide.
     */
    return $this;
  }

  /**
   * Retourne les traductions disponibles pour ce modèle.
   *
   * - Si un champ est fourni ($key), retourne une map :
   *   ['en' => 'Title', 'fr' => 'Titre']
   *
   * - Sinon, retourne toutes les valeurs traduisibles par langue :
   *   [
   *     'en' => ['title' => 'Title', 'description' => '...'],
   *     'fr' => ['title' => 'Titre', 'description' => '...'],
   *   ]
   *
   * Cette méthode est idéale pour :
   * - formulaires multi-langues
   * - exports API / JSON
   * - interfaces d'administration
   */
  public function getTranslations(?string $key = null): array
  {
    /**
     * Récupère toutes les traductions déjà chargées en mémoire
     * (ou les charge si nécessaire).
     * Aucune requête inutile n'est faite ici.
     */
    $translations = $this->getLoadedTranslations();

    return $translations->mapWithKeys(function ($translation) use ($key) {
      /**
       * Récupération de la locale associée à cette traduction.
       */
      $locale = $translation->{$this->getLocaleColumn()};

      /**
       * Si un champ précis est demandé,
       * on retourne uniquement la valeur de ce champ.
       *
       * Exemple :
       * ['en' => 'Hello']
       */
      if ($key !== null) {
        return [$locale => $translation->{$key}];
      }

      /**
       * Sinon, on retourne toutes les valeurs traduisibles
       * pour cette locale.
       */
      return [$locale => $translation->only(
        $this->getTranslatableAttributes()
      )];
    })->toArray();
  }
}
