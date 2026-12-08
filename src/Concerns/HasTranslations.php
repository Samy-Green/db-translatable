<?php

namespace DbTranslatable\Concerns;

use DbTranslatable\Concerns\Scopes\HasTranslationScopes;
use DbTranslatable\Exceptions\LocaleNotWritableException;
use DbTranslatable\Exceptions\MissingTranslationException;
use DbTranslatable\Support\LocaleResolver;
use DbTranslatable\Support\TranslationCache;
use DbTranslatable\Support\TranslationProxy;
use DbTranslatable\Support\TranslationReadMode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Traductions d'un modèle Eloquent stockées dans une table dédiée
 * (une ligne par locale).
 *
 * Propriétés optionnelles du modèle :
 *  - array  $translatable          : attributs traduisibles (obligatoire en pratique)
 *  - string $translationModel      : classe du modèle de traduction (défaut : {Modèle}Translation)
 *  - string $translationForeignKey : clé étrangère dans la table de traduction
 *  - array  $skippedGetters        : attributs toujours lus sur la table principale
 *  - array  $skippedSetters        : attributs toujours écrits sur la table principale
 *
 * @property-read array $available_locales Liste des locales disponibles pour ce modèle
 *
 * @mixin \Illuminate\Database\Eloquent\Model
 */
trait HasTranslations
{
    use HasTranslationScopes;

    /**
     * Locale forcée uniquement pour cette instance.
     * Ne touche PAS à la configuration globale.
     */
    protected ?string $forcedLocale = null;

    /**
     * Boot du trait : enregistrement des hooks Eloquent.
     */
    public static function bootHasTranslations(): void
    {
        /**
         * Chargement anticipé des traductions (`with`) plutôt qu'un
         * `loadMissing()` par modèle récupéré, qui provoquait une requête
         * par enregistrement (N+1). Désactivable ponctuellement avec
         * `withoutGlobalScope('db-translatable.autoload')`.
         */
        static::addGlobalScope('db-translatable.autoload', function (Builder $query) {
            if (config('db-translatable.eloquent.autoload')) {
                $query->with($query->getModel()->getTranslationsRelationName());
            }
        });

        // Après sauvegarde du modèle principal, on persiste les traductions
        static::saved(function (Model $model) {
            $model->saveTranslations();
            $model->translationCache()->forget($model);
        });

        static::deleted(function (Model $model) {
            $model->translationCache()->forget($model);
        });

        // Suppression des traductions associées (si pas de cascade en base)
        static::deleting(function (Model $model) {
            // Soft delete du parent : les traductions sont conservées
            if (in_array(SoftDeletes::class, class_uses_recursive($model), true) && ! $model->isForceDeleting()) {
                return;
            }

            $model->purgeTranslations();
            $model->translationCache()->forget($model);
        });
    }

    // =================================================================
    //  RELATION ET CONVENTIONS
    // =================================================================

    /**
     * Relation de traduction par défaut. Peut être surchargée dans le modèle.
     */
    public function translations(): HasMany
    {
        return $this->hasMany($this->getTranslationModelClass(), $this->getTranslationForeignKey());
    }

    /**
     * Liste des attributs traduisibles.
     *
     * @return list<string>
     */
    public function getTranslatableAttributes(): array
    {
        return property_exists($this, 'translatable') ? array_values((array) $this->translatable) : [];
    }

    /**
     * Vérifie si un attribut est traduisible.
     */
    public function isTranslatableAttribute(string $key): bool
    {
        return in_array($key, $this->getTranslatableAttributes(), true);
    }

    /**
     * Classe du modèle de traduction.
     *
     * @return class-string<Model>
     */
    public function getTranslationModelClass(): string
    {
        if (property_exists($this, 'translationModel') && ! empty($this->translationModel)) {
            return $this->translationModel;
        }

        return static::class.'Translation';
    }

    /**
     * Nom de la clé étrangère dans la table de traduction.
     * Priorité : propriété du modèle > configuration > convention Laravel.
     */
    public function getTranslationForeignKey(): string
    {
        if (property_exists($this, 'translationForeignKey') && ! empty($this->translationForeignKey)) {
            return $this->translationForeignKey;
        }

        return config('db-translatable.tables.foreign_key') ?: $this->getForeignKey();
    }

    /**
     * Nom de la relation de traduction.
     */
    public function getTranslationsRelationName(): string
    {
        return config('db-translatable.eloquent.relation') ?: 'translations';
    }

    /**
     * Nom de la colonne de locale.
     */
    public function getLocaleColumn(): string
    {
        return config('db-translatable.tables.locale_column') ?: 'locale';
    }

    // =================================================================
    //  ACCÈS AUX ATTRIBUTS
    // =================================================================

    /**
     * Getter Eloquent surchargé pour les champs traduits.
     */
    public function getAttribute($key)
    {
        if (
            is_string($key)
            && $this->isTranslatableAttribute($key)
            && config('db-translatable.eloquent.dynamic_access')
            && ! in_array($key, $this->getSkippedGetters(), true)
        ) {
            return $this->getTranslatedAttribute($key);
        }

        return parent::getAttribute($key);
    }

    /**
     * Setter Eloquent surchargé pour les champs traduits.
     */
    public function setAttribute($key, $value)
    {
        if (
            is_string($key)
            && $this->isTranslatableAttribute($key)
            && ! in_array($key, $this->getSkippedSetters(), true)
        ) {
            $this->setTranslatedAttributeForLocale($key, $value, $this->getLocaleToUse());

            return $this;
        }

        return parent::setAttribute($key, $value);
    }

    /**
     * Ajoute les attributs traduits (locale courante) à la sérialisation
     * (`toArray()`, `toJson()`, réponses JSON), en respectant `$hidden`
     * et `$visible`. Désactivable via `eloquent.serialize_translations`.
     */
    public function attributesToArray()
    {
        $attributes = parent::attributesToArray();

        if (! config('db-translatable.eloquent.serialize_translations', true)) {
            return $attributes;
        }

        $translated = [];

        foreach ($this->getTranslatableAttributes() as $key) {
            if (in_array($key, $this->getSkippedGetters(), true)) {
                continue;
            }

            // Jamais d'exception pendant la sérialisation, même en mode strict
            $translated[$key] = $this->readTranslatedValue(
                $key,
                $this->getLocaleToUse(),
                $this->shouldUseFallback(),
                strict: false
            );
        }

        return array_merge($attributes, $this->getArrayableItems($translated));
    }

    /**
     * Valeur traduite d'un attribut dans la locale courante (ou forcée),
     * replis compris selon la configuration.
     *
     * @throws MissingTranslationException en mode strict
     */
    public function getTranslatedAttribute(string $key): mixed
    {
        return $this->readTranslatedValue($key, $this->getLocaleToUse(), $this->shouldUseFallback());
    }

    /**
     * Valeur traduite pour une locale donnée.
     * Retourne la valeur manquante configurée si absente.
     *
     * @throws MissingTranslationException en mode strict
     */
    public function getTranslatedAttributeForLocale(string $key, string $locale, ?bool $useFallback = null): mixed
    {
        $this->assertLocaleAllowed($locale);

        $useFallback ??= $this->localeResolver()->useFallback(TranslationReadMode::AUTO);

        return $this->readTranslatedValue($key, $locale, $useFallback);
    }

    /**
     * Définit la valeur traduite pour une locale donnée.
     * Crée la traduction (en mémoire) si elle n'existe pas ; elle sera
     * persistée à la prochaine sauvegarde du modèle principal.
     */
    public function setTranslatedAttributeForLocale(string $key, mixed $value, string $locale): void
    {
        $this->assertLocaleAllowed($locale);
        $this->assertLocaleWritable($locale);

        $this->getTranslationOrNew($locale)->setAttribute($key, $value);
    }

    /**
     * Récupère la traduction pour une locale, ou en crée une nouvelle
     * instance (non persistée) rattachée au modèle.
     */
    public function getTranslationOrNew(string $locale): Model
    {
        $translations = $this->currentTranslations();

        $translation = $translations->firstWhere($this->getLocaleColumn(), $locale);

        if ($translation === null) {
            $translation = $this->translations()->make([]);
            $translation->setAttribute($this->getLocaleColumn(), $locale);

            $translations->push($translation);
        }

        return $translation;
    }

    /**
     * Retourne la traduction existante pour une locale, ou null.
     */
    public function getTranslation(string $locale): ?Model
    {
        return $this->currentTranslations()->firstWhere($this->getLocaleColumn(), $locale);
    }

    /**
     * Indique si des traductions ont été modifiées en mémoire
     * et pas encore enregistrées.
     */
    public function hasDirtyTranslations(): bool
    {
        if (! $this->relationLoaded($this->getTranslationsRelationName())) {
            return false;
        }

        return $this->getRelation($this->getTranslationsRelationName())
            ->contains(fn (Model $translation) => ! $translation->exists || $translation->isDirty());
    }

    // =================================================================
    //  LOCALE DE L'INSTANCE
    // =================================================================

    /**
     * Force une locale pour ce modèle uniquement.
     *
     * Exemple : $model->useLocale('en')->title;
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
     * Locale effectivement utilisée par l'instance (forcée ou courante).
     */
    public function getLocaleToUse(): string
    {
        return $this->forcedLocale ?? $this->localeResolver()->current();
    }

    /**
     * Exécute un callback en forçant temporairement une locale sur le modèle.
     * La locale précédente est restaurée, même si le callback lève une exception.
     *
     * @param  callable(static): mixed  $callback
     */
    public function withLocale(string $locale, callable $callback): static
    {
        $previous = $this->forcedLocale;

        $this->useLocale($locale);

        try {
            $callback($this);
        } finally {
            $this->forcedLocale = $previous;
        }

        return $this;
    }

    /**
     * Accès explicite à une traduction donnée.
     *
     * Exemple : $model->translation('en')->title;
     */
    public function translation(string $locale): TranslationProxy
    {
        $this->assertLocaleAllowed($locale);

        return new TranslationProxy($this, $locale);
    }

    // =================================================================
    //  LECTURE GROUPÉE
    // =================================================================

    /**
     * Locales disponibles pour cet enregistrement.
     *
     * @return list<string>
     */
    public function getAvailableLocales(): array
    {
        return $this->currentTranslations()
            ->pluck($this->getLocaleColumn())
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Accesseur `$model->available_locales`.
     *
     * @return list<string>
     */
    public function getAvailableLocalesAttribute(): array
    {
        return $this->getAvailableLocales();
    }

    /**
     * Vérifie si une traduction existe pour la locale spécifiée.
     */
    public function hasLocale(string $locale): bool
    {
        return in_array($locale, $this->getAvailableLocales(), true);
    }

    /**
     * Traductions disponibles pour ce modèle.
     *
     * - Avec un champ ($key) : ['en' => 'Title', 'fr' => 'Titre']
     * - Sans champ : ['en' => ['title' => 'Title', ...], 'fr' => [...]]
     *
     * @return array<string, mixed>
     */
    public function getTranslations(?string $key = null): array
    {
        $localeColumn = $this->getLocaleColumn();
        $attributes = $this->getTranslatableAttributes();

        return $this->currentTranslations()
            ->mapWithKeys(fn (Model $translation) => [
                $translation->getAttribute($localeColumn) => $key !== null
                    ? $translation->getAttribute($key)
                    : $translation->only($attributes),
            ])
            ->all();
    }

    // =================================================================
    //  SUPPRESSION
    // =================================================================

    /**
     * Supprime la traduction pour une ou plusieurs locales.
     *
     * @param  string|list<string>  $locales
     */
    public function deleteTranslation(string|array $locales): void
    {
        $locales = (array) $locales;

        $this->deleteTranslationsWhere(fn ($query) => $query->whereIn($this->getLocaleColumn(), $locales));

        $this->forgetLoadedTranslations(fn (Model $t) => in_array($t->getAttribute($this->getLocaleColumn()), $locales, true));
    }

    /**
     * Supprime plusieurs locales d'un coup (alias de deleteTranslation).
     *
     * @param  list<string>  $locales
     */
    public function deleteTranslations(array $locales): void
    {
        $this->deleteTranslation($locales);
    }

    /**
     * Supprime toutes les locales sauf celles spécifiées.
     *
     * @param  string|list<string>  $locales
     */
    public function deleteTranslationsExcept(string|array $locales): void
    {
        $locales = (array) $locales;

        $this->deleteTranslationsWhere(fn ($query) => $query->whereNotIn($this->getLocaleColumn(), $locales));

        $this->forgetLoadedTranslations(fn (Model $t) => ! in_array($t->getAttribute($this->getLocaleColumn()), $locales, true));
    }

    // =================================================================
    //  DUPLICATION
    // =================================================================

    /**
     * Duplique le modèle ET ses traductions.
     *
     * Sans cette surcharge, `replicate()` partageait les instances de
     * traduction de l'original : modifier la copie modifiait l'original.
     */
    public function replicate(?array $except = null)
    {
        $instance = parent::replicate($except);

        $relation = $this->getTranslationsRelationName();

        if ($this->exists || $this->relationLoaded($relation)) {
            $foreignKey = $this->getTranslationForeignKey();

            $copies = $this->currentTranslations()->map(
                fn (Model $translation) => $translation->replicate([$foreignKey])
            );

            $instance->setRelation($relation, $copies);
        }

        return $instance;
    }

    // =================================================================
    //  INTERNES
    // =================================================================

    /**
     * Traductions de l'instance : relation chargée, cache, ou requête.
     * Pour un modèle non persisté, une collection vide est initialisée
     * (aucune requête inutile).
     */
    protected function currentTranslations(): Collection
    {
        $relation = $this->getTranslationsRelationName();

        if ($this->relationLoaded($relation)) {
            return $this->getRelation($relation);
        }

        if (! $this->exists) {
            $this->setRelation($relation, $this->translations()->getRelated()->newCollection());

            return $this->getRelation($relation);
        }

        return $this->getLoadedTranslations();
    }

    /**
     * Charge les traductions (relation déjà chargée > cache > base)
     * et les synchronise avec la relation Eloquent.
     */
    protected function getLoadedTranslations(): Collection
    {
        $relation = $this->getTranslationsRelationName();

        if ($this->relationLoaded($relation)) {
            return $this->getRelation($relation);
        }

        $translations = $this->translationCache()->remember(
            $this,
            fn () => $this->translations()->get()
        );

        $this->setRelation($relation, $translations);

        return $translations;
    }

    /**
     * Lecture d'une valeur traduite avec cascade de replis.
     */
    protected function readTranslatedValue(string $key, string $locale, bool $useFallback, ?bool $strict = null): mixed
    {
        $resolver = $this->localeResolver();
        $translations = $this->currentTranslations();
        $localeColumn = $this->getLocaleColumn();

        $translation = $translations->firstWhere($localeColumn, $locale);

        if ($translation === null && $useFallback) {
            foreach ($resolver->fallbacksFor($locale) as $fallbackLocale) {
                if ($translation = $translations->firstWhere($localeColumn, $fallbackLocale)) {
                    break;
                }
            }
        }

        if ($translation === null && ($strict ?? $resolver->strict())) {
            throw MissingTranslationException::make($key, $locale);
        }

        return $translation?->getAttribute($key) ?? $resolver->getMissingValue();
    }

    /**
     * Le repli est-il actif pour le mode de lecture courant de l'instance ?
     */
    protected function shouldUseFallback(): bool
    {
        return $this->localeResolver()->useFallback(
            $this->forcedLocale === null ? TranslationReadMode::AUTO : TranslationReadMode::FORCED
        );
    }

    /**
     * Persistance des traductions chargées en mémoire.
     * Ne déclenche aucune requête si les traductions n'ont pas été touchées.
     */
    protected function saveTranslations(): void
    {
        $relation = $this->getTranslationsRelationName();

        if (! $this->relationLoaded($relation)) {
            return;
        }

        $pending = $this->getRelation($relation)
            ->filter(fn (Model $translation) => ! $translation->exists || $translation->isDirty());

        if ($pending->isEmpty()) {
            return;
        }

        $foreignKey = $this->getTranslationForeignKey();

        $pending->first()->getConnection()->transaction(function () use ($pending, $foreignKey) {
            foreach ($pending as $translation) {
                // Rattachement au parent (nouvelle traduction ou parent tout juste créé)
                if (! $translation->exists || $translation->getAttribute($foreignKey) === null) {
                    $translation->setAttribute($foreignKey, $this->getKey());
                }

                $translation->save();
            }
        });
    }

    /**
     * Supprime définitivement toutes les traductions (suppression du parent).
     */
    protected function purgeTranslations(): void
    {
        $this->deleteTranslationsWhere(fn ($query) => $query);

        $this->unsetRelation($this->getTranslationsRelationName());
    }

    /**
     * Supprime définitivement (forceDelete si SoftDeletes) les traductions
     * correspondant à une contrainte, puis invalide le cache.
     *
     * @param  callable(HasMany): mixed  $constraint
     */
    protected function deleteTranslationsWhere(callable $constraint): void
    {
        if ($this->exists) {
            $query = $this->translations();
            $constraint($query);

            $this->translationModelUsesSoftDeletes() ? $query->forceDelete() : $query->delete();
        }

        $this->translationCache()->forget($this);
    }

    /**
     * Retire de la relation chargée les traductions correspondant au filtre.
     *
     * @param  callable(Model): bool  $shouldForget
     */
    protected function forgetLoadedTranslations(callable $shouldForget): void
    {
        $relation = $this->getTranslationsRelationName();

        if ($this->relationLoaded($relation)) {
            $this->setRelation($relation, $this->getRelation($relation)->reject($shouldForget)->values());
        }
    }

    protected function translationModelUsesSoftDeletes(): bool
    {
        return in_array(SoftDeletes::class, class_uses_recursive($this->getTranslationModelClass()), true);
    }

    /**
     * Colonnes à ignorer pour la lecture (configuration + modèle).
     *
     * @return list<string>
     */
    protected function getSkippedGetters(): array
    {
        return $this->mergeSkipped('skipped_getters', property_exists($this, 'skippedGetters') ? $this->skippedGetters : []);
    }

    /**
     * Colonnes à ignorer pour l'écriture (configuration + modèle).
     *
     * @return list<string>
     */
    protected function getSkippedSetters(): array
    {
        return $this->mergeSkipped('skipped_setters', property_exists($this, 'skippedSetters') ? $this->skippedSetters : []);
    }

    /**
     * @return list<string>
     */
    private function mergeSkipped(string $configKey, mixed $modelSpecific): array
    {
        return array_values(array_unique(array_merge(
            (array) config("db-translatable.eloquent.{$configKey}", []),
            (array) $modelSpecific
        )));
    }

    protected function localeResolver(): LocaleResolver
    {
        return app(LocaleResolver::class);
    }

    protected function translationCache(): TranslationCache
    {
        return app(TranslationCache::class);
    }

    /**
     * Détermine la locale réellement utilisée par le modèle.
     */
    protected function resolveLocale(): string
    {
        return $this->getLocaleToUse();
    }

    /**
     * Vérifie si une locale est autorisée par la configuration.
     */
    protected function assertLocaleAllowed(string $locale): void
    {
        $this->localeResolver()->assertLocaleIsAllowed($locale);
    }

    /**
     * Interdit l'écriture dans une locale absente si
     * `prevent_writing_unknown_locale` est actif.
     */
    protected function assertLocaleWritable(string $locale): void
    {
        if (! config('db-translatable.locale.prevent_writing_unknown_locale')) {
            return;
        }

        if (! $this->hasLocale($locale)) {
            throw LocaleNotWritableException::make($locale);
        }
    }
}
