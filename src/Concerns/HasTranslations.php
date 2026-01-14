<?php

namespace DbTranslatable\Concerns;

use DbTranslatable\Concerns\Scopes\HasTranslationScopes;
use DbTranslatable\Support\LocaleResolver;
use DbTranslatable\Support\TranslationCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

trait HasTranslations
{
  use HasTranslationScopes;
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
    if ($this->isTranslatableAttribute($key)) {
      $this->setTranslatedAttributeValue($key, $value);
      return $this;
    }

    return parent::setAttribute($key, $value);
  }

  /**
   * Vérifie si un attribut est traduisible.
   */
  protected function isTranslatableAttribute(string $key): bool
  {
    return in_array($key, $this->getTranslatableAttributes(), true);
  }

  /**
   * Récupère la valeur traduite d'un attribut.
   */
  protected function getTranslatedAttributeValue(string $key)
  {
    $translations = $this->getRelationValue(
      $this->getTranslationsRelationName()
    );

    if (! $translations) {
      $translations = $this->translationCache()->remember(
        $this,
        fn() => $this->translations()->get()
      );

      $this->setRelation(
        $this->getTranslationsRelationName(),
        $translations
      );
    }


    if (! $translations) {
      return null;
    }

    $resolver = $this->localeResolver();
    $localeColumn = $this->getLocaleColumn();

    $translation = $translations->firstWhere(
      $localeColumn,
      $resolver->current()
    );

    if (! $translation && $resolver->useFallback()) {
      $translation = $translations->firstWhere(
        $localeColumn,
        $resolver->fallback()
      );
    }

    if (! $translation && $resolver->strict()) {
      throw new \RuntimeException(
        "Traduction manquante pour l'attribut [{$key}]"
      );
    }

    return $translation?->{$key};
  }

  /**
   * Définit la valeur traduite d'un attribut
   * pour la locale courante.
   */
  protected function setTranslatedAttributeValue(string $key, $value): void
  {
    $locale = $this->localeResolver()->current();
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
  protected function getTranslationModelClass(): string
  {
    if (property_exists($this, 'translationModel')) {
      return $this->translationModel;
    }

    return get_class($this) . 'Translation';
  }

  /**
   * Nom de la clé étrangère dans la table de traduction.
   */
  protected function getTranslationForeignKey(): string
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
      $translations = $this->translations()->get();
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
      $translations = $this->translations()->get();
      $this->setRelation($relation, $translations);
    }

    return $translations->pluck($this->getLocaleColumn())
      ->contains($locale);
  }


  protected function localeResolver(): LocaleResolver
  {
    return app(LocaleResolver::class);
  }

  protected function translationCache(): TranslationCache
  {
    return app(TranslationCache::class);
  }
}
