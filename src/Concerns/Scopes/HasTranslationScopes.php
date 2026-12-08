<?php

namespace DbTranslatable\Concerns\Scopes;

use Illuminate\Database\Eloquent\Builder;

/**
 * Scopes complets pour les traductions
 *
 * @method \Illuminate\Database\Eloquent\Builder whereAnyT(array $columns, $operator = null, $value = null, $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder whereAllT(array $columns, $operator = null, $value = null, $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder whereAnySmart(array $columns, $operator = null, $value = null, $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder whereAllSmart(array $columns, $operator = null, $value = null, $locale = null)
 *
 * @method \Illuminate\Database\Eloquent\Builder searchT(string|callable $column, string $search = '', ?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder searchAnyT(array $columns, string $search, ?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder searchSmart(string|callable $column, string $search = '', ?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder searchAnySmart(array $columns, string $search, ?string $locale = null)
 *
 * @method \Illuminate\Database\Eloquent\Builder hasTranslation(?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder doesntHaveTranslation(?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder hasTranslations(array $locales)
 * @method \Illuminate\Database\Eloquent\Builder hasAnyTranslation(array $locales)
 * @method \Illuminate\Database\Eloquent\Builder doesntHaveAnyTranslation(array $locales)
 *
 * @method \Illuminate\Database\Eloquent\Builder whereTranslationComplete(?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder whereTranslationPartial(?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder whereTranslationEmpty(?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder whereAllTranslationsComplete(array $locales)
 *
 * @method \Illuminate\Database\Eloquent\Builder whereColumnTranslated(string|callable $column, ?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder whereColumnNotTranslated(string|callable $column, ?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder whereColumnsTranslated(array $columns, ?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder whereAnyColumnTranslated(array $columns, ?string $locale = null)
 *
 * @method \Illuminate\Database\Eloquent\Builder withTranslationCount()
 * @method \Illuminate\Database\Eloquent\Builder hasExactlyTranslations(int $count)
 * @method \Illuminate\Database\Eloquent\Builder hasMinTranslations(int $count)
 * @method \Illuminate\Database\Eloquent\Builder hasMaxTranslations(int $count)
 *
 * @internal
 */
trait HasTranslationScopes
{
    use HasTranslationBaseScopes;
    use HasTranslationStrictScopes;

    /* ---------------- WHERE ANY ---------------- */

    public function scopeWhereAnyT(Builder $query, array $columns, $operator = null, $value = null, $locale = null): Builder
    {
        return $query->where(function ($q) use ($columns, $operator, $value, $locale, $query) {
            $this->inheritScopeState($query, $q);
            foreach ($columns as $col) {
                if ($this->isScopeCallback($col)) {
                    $q->orWhere(function ($subQ) use ($col, $locale, $q) {
                        $this->inheritScopeState($q, $subQ);
                        $this->scopeWhereT($subQ, $col, null, null, $locale);
                    });
                } else {
                    $q->orWhereT($col, $operator, $value, $locale);
                }
            }
        });
    }

    public function scopeWhereAnySmart(Builder $query, array $columns, $operator = null, $value = null, $locale = null): Builder
    {
        return $query->where(function ($q) use ($columns, $operator, $value, $locale, $query) {
            $this->inheritScopeState($query, $q);
            foreach ($columns as $col) {
                if ($this->isScopeCallback($col)) {
                    $q->orWhere(function ($subQ) use ($col, $locale, $q) {
                        $this->inheritScopeState($q, $subQ);
                        $this->scopeWhereSmart($subQ, $col, null, null, $locale);
                    });
                } else {
                    $q->orWhereSmart($col, $operator, $value, $locale);
                }
            }
        });
    }

    public function scopeWhereAnyStrictT(Builder $query, array $columns, $operator = null, $value = null, $locale = null): Builder
    {
        return $query->where(function ($q) use ($columns, $operator, $value, $locale, $query) {
            $this->inheritScopeState($query, $q);
            foreach ($columns as $col) {
                if ($this->isScopeCallback($col)) {
                    $q->orWhere(function ($subQ) use ($col, $locale, $q) {
                        $this->inheritScopeState($q, $subQ);
                        $this->scopeWhereStrictT($subQ, $col, null, null, $locale);
                    });
                } else {
                    $q->orWhereStrictT($col, $operator, $value, $locale);
                }
            }
        });
    }

    public function scopeWhereAnyStrictSmart(Builder $query, array $columns, $operator = null, $value = null, $locale = null): Builder
    {
        return $query->where(function ($q) use ($columns, $operator, $value, $locale, $query) {
            $this->inheritScopeState($query, $q);
            foreach ($columns as $col) {
                if ($this->isScopeCallback($col)) {
                    $q->orWhere(function ($subQ) use ($col, $locale, $q) {
                        $this->inheritScopeState($q, $subQ);
                        $this->scopeWhereStrictSmart($subQ, $col, null, null, $locale);
                    });
                } else {
                    $q->orWhereStrictSmart($col, $operator, $value, $locale);
                }
            }
        });
    }

    /* ---------------- WHERE ALL ---------------- */

    public function scopeWhereAllT(Builder $query, array $columns, $operator = null, $value = null, $locale = null): Builder
    {
        foreach ($columns as $col) {
            if ($this->isScopeCallback($col)) {
                $query->where(function ($subQ) use ($col, $locale, $query) {
                    $this->inheritScopeState($query, $subQ);
                    $this->scopeWhereT($subQ, $col, null, null, $locale);
                });
            } else {
                $query->whereT($col, $operator, $value, $locale);
            }
        }
        return $query;
    }

    public function scopeWhereAllSmart(Builder $query, array $columns, $operator = null, $value = null, $locale = null): Builder
    {
        foreach ($columns as $col) {
            if ($this->isScopeCallback($col)) {
                $query->where(function ($subQ) use ($col, $locale, $query) {
                    $this->inheritScopeState($query, $subQ);
                    $this->scopeWhereSmart($subQ, $col, null, null, $locale);
                });
            } else {
                $query->whereSmart($col, $operator, $value, $locale);
            }
        }
        return $query;
    }

    public function scopeWhereAllStrictT(Builder $query, array $columns, $operator = null, $value = null, $locale = null): Builder
    {
        foreach ($columns as $col) {
            if ($this->isScopeCallback($col)) {
                $query->where(function ($subQ) use ($col, $locale, $query) {
                    $this->inheritScopeState($query, $subQ);
                    $this->scopeWhereStrictT($subQ, $col, null, null, $locale);
                });
            } else {
                $query->whereStrictT($col, $operator, $value, $locale);
            }
        }
        return $query;
    }

    public function scopeWhereAllStrictSmart(Builder $query, array $columns, $operator = null, $value = null, $locale = null): Builder
    {
        foreach ($columns as $col) {
            if ($this->isScopeCallback($col)) {
                $query->where(function ($subQ) use ($col, $locale, $query) {
                    $this->inheritScopeState($query, $subQ);
                    $this->scopeWhereStrictSmart($subQ, $col, null, null, $locale);
                });
            } else {
                $query->whereStrictSmart($col, $operator, $value, $locale);
            }
        }
        return $query;
    }

/* ---------------- SCOPES VRAIMENT UTILES EN + ---------------- */

    /**
     * Recherche fulltext (utile pour les titres/descriptions traduites)
     */
    public function scopeSearchT(Builder $query, string|callable $column, string $search = '', ?string $locale = null): Builder
    {
        $locales = $this->getLocalesForScope($locale, $query);
        $searchTerm = '%' . $search . '%';

        return $query->whereHas(
            $this->getTranslationsRelationName(),
            function ($q) use ($column, $searchTerm, $locales) {
                if ($this->isScopeCallback($column)) {
                    $column($q);
                } else {
                    $q->where($column, 'LIKE', $searchTerm);
                }
                $q->whereIn($this->getLocaleColumn(), $locales);
            }
        );
    }

    public function scopeSearchSmart(Builder $query, string|callable $column, string $search = '', ?string $locale = null): Builder
    {
        if ($this->isScopeCallback($column)) {
            return $this->scopeSearchT($query, $column, $search, $locale);
        }

        return $this->isTranslatableAttribute($column)
            ? $this->scopeSearchT($query, $column, $search, $locale)
            : $query->where($column, 'LIKE', '%' . $search . '%');
    }

    /**
     * Recherche fulltext multi-colonnes
     */
    public function scopeSearchAnyT(Builder $query, array $columns, string $search, ?string $locale = null): Builder
    {
        $locales = $this->getLocalesForScope($locale, $query);
        $searchTerm = '%' . $search . '%';

        return $query->where(function ($q) use ($columns, $searchTerm, $locales, $query) {
            $this->inheritScopeState($query, $q);
            foreach ($columns as $column) {
                if ($this->isScopeCallback($column)) {
                    $q->orWhereHas(
                        $this->getTranslationsRelationName(),
                        function ($subQ) use ($column, $locales) {
                            $column($subQ);
                            $subQ->whereIn($this->getLocaleColumn(), $locales);
                        }
                    );
                } else {
                    $q->orWhereHas(
                        $this->getTranslationsRelationName(),
                        fn ($subQ) => $subQ->where($column, 'LIKE', $searchTerm)->whereIn($this->getLocaleColumn(), $locales)
                    );
                }
            }
        });
    }

    public function scopeSearchAnySmart(Builder $query, array $columns, string $search, ?string $locale = null): Builder
    {
        return $query->where(function ($q) use ($columns, $search, $locale, $query) {
            $this->inheritScopeState($query, $q);
            foreach ($columns as $column) {
                if ($this->isScopeCallback($column)) {
                    $q->orWhere(function ($subQ) use ($column, $search, $locale, $q) {
                        $this->inheritScopeState($q, $subQ);
                        $subQ->searchT($column, $search, $locale);
                    });
                } elseif ($this->isTranslatableAttribute($column)) {
                    $q->orWhere(function ($subQ) use ($column, $search, $locale, $q) {
                        $this->inheritScopeState($q, $subQ);
                        $subQ->searchT($column, $search, $locale);
                    });
                } else {
                    $q->orWhere($column, 'LIKE', '%' . $search . '%');
                }
            }
        });
    }

    public function scopeSearchAnyStrictT(Builder $query, array $columns, string $search, ?string $locale = null): Builder
    {
        $locale = $locale ?? $this->localeResolver()->current();
        $searchTerm = '%' . $search . '%';

        return $query->where(function ($q) use ($columns, $searchTerm, $locale, $query) {
            $this->inheritScopeState($query, $q);
            foreach ($columns as $column) {
                if ($this->isScopeCallback($column)) {
                    $q->orWhereHas(
                        $this->getTranslationsRelationName(),
                        function ($subQ) use ($column, $locale) {
                            $column($subQ);
                            $subQ->where($this->getLocaleColumn(), $locale);
                        }
                    );
                } else {
                    $q->orWhereHas(
                        $this->getTranslationsRelationName(),
                        fn ($subQ) => $subQ->where($column, 'LIKE', $searchTerm)->where($this->getLocaleColumn(), $locale)
                    );
                }
            }
        });
    }

    public function scopeSearchAnyStrictSmart(Builder $query, array $columns, string $search, ?string $locale = null): Builder
    {
        return $query->where(function ($q) use ($columns, $search, $locale, $query) {
            $this->inheritScopeState($query, $q);
            foreach ($columns as $column) {
                if ($this->isScopeCallback($column)) {
                    $q->orWhere(function ($subQ) use ($column, $search, $locale, $q) {
                        $this->inheritScopeState($q, $subQ);
                        $subQ->searchStrictT($column, $search, $locale);
                    });
                } elseif ($this->isTranslatableAttribute($column)) {
                    $q->orWhere(function ($subQ) use ($column, $search, $locale, $q) {
                        $this->inheritScopeState($q, $subQ);
                        $subQ->searchStrictT($column, $search, $locale);
                    });
                } else {
                    $q->orWhere($column, 'LIKE', '%' . $search . '%');
                }
            }
        });
    }

    /* ---------------- HAS TRANSLATION ---------------- */

    /**
     * Vérifie si une traduction existe pour une locale donnée
     */
    public function scopeHasTranslation(Builder $query, ?string $locale = null): Builder
    {
        $locales = $this->getLocalesForScope($locale, $query);

        return $query->whereHas(
            $this->getTranslationsRelationName(),
            fn ($q) => $q->whereIn($this->getLocaleColumn(), $locales)
        );
    }

    public function scopeDoesntHaveTranslation(Builder $query, ?string $locale = null): Builder
    {
        $locales = $this->getLocalesForScope($locale, $query);

        return $query->whereDoesntHave(
            $this->getTranslationsRelationName(),
            fn ($q) => $q->whereIn($this->getLocaleColumn(), $locales)
        );
    }

    /**
     * Vérifie si des traductions existent pour TOUTES les locales données
     */
    public function scopeHasTranslations(Builder $query, array $locales): Builder
    {
        foreach ($locales as $locale) {
            $query->whereHas(
                $this->getTranslationsRelationName(),
                fn ($q) => $q->where($this->getLocaleColumn(), $locale)
            );
        }

        return $query;
    }

    /**
     * Vérifie si des traductions existent pour AU MOINS UNE des locales données
     */
    public function scopeHasAnyTranslation(Builder $query, array $locales): Builder
    {
        return $query->whereHas(
            $this->getTranslationsRelationName(),
            fn ($q) => $q->whereIn($this->getLocaleColumn(), $locales)
        );
    }

    /**
     * Ne garde que les enregistrements n'ayant AUCUNE traduction dans les locales données
     */
    public function scopeDoesntHaveAnyTranslation(Builder $query, array $locales): Builder
    {
        return $query->whereDoesntHave(
            $this->getTranslationsRelationName(),
            fn ($q) => $q->whereIn($this->getLocaleColumn(), $locales)
        );
    }

    /* ---------------- TRANSLATION COMPLETENESS ---------------- */

    /**
     * Filtre les modèles dont TOUTES les colonnes traduites sont remplies pour une locale
     */
    public function scopeWhereTranslationComplete(Builder $query, ?string $locale = null): Builder
    {
        $locales = $this->getLocalesForScope($locale, $query);
        $translatableColumns = $this->getTranslatableAttributes();

        return $query->whereHas($this->getTranslationsRelationName(), function ($q) use ($locales, $translatableColumns) {
            $q->whereIn($this->getLocaleColumn(), $locales);
            foreach ($translatableColumns as $column) {
                $q->whereNotNull($column);
            }
        });
    }

    /**
     * Filtre les modèles ayant AU MOINS UNE colonne traduite remplie pour une locale
     */
    public function scopeWhereTranslationPartial(Builder $query, ?string $locale = null): Builder
    {
        $locales = $this->getLocalesForScope($locale, $query);
        $translatableColumns = $this->getTranslatableAttributes();

        return $query->whereHas($this->getTranslationsRelationName(), function ($q) use ($locales, $translatableColumns) {
            $q->whereIn($this->getLocaleColumn(), $locales)
                ->where(function ($subQ) use ($translatableColumns) {
                    foreach ($translatableColumns as $column) {
                        $subQ->orWhereNotNull($column);
                    }
                });
        });
    }

    /**
     * Filtre les modèles dont TOUTES les colonnes traduites sont vides pour une locale
     */
    public function scopeWhereTranslationEmpty(Builder $query, ?string $locale = null): Builder
    {
        $locales = $this->getLocalesForScope($locale, $query);
        $translatableColumns = $this->getTranslatableAttributes();

        return $query->whereHas($this->getTranslationsRelationName(), function ($q) use ($locales, $translatableColumns) {
            $q->whereIn($this->getLocaleColumn(), $locales);
            foreach ($translatableColumns as $column) {
                $q->whereNull($column);
            }
        });
    }

    /**
     * Filtre les modèles ayant des traductions complètes pour TOUTES les locales données
     */
    public function scopeWhereAllTranslationsComplete(Builder $query, array $locales): Builder
    {
        foreach ($locales as $locale) {
            $query->whereTranslationComplete($locale);
        }

        return $query;
    }

    /* ---------------- SPECIFIC COLUMN CHECKS ---------------- */

    /**
     * Vérifie si une colonne spécifique est traduite pour une locale
     */
    public function scopeWhereColumnTranslated(Builder $query, string|callable $column, ?string $locale = null): Builder
    {
        $locales = $this->getLocalesForScope($locale, $query);

        return $query->whereHas($this->getTranslationsRelationName(), function ($q) use ($column, $locales) {
            if ($this->isScopeCallback($column)) {
                $column($q);
            } else {
                $q->whereNotNull($column);
            }
            $q->whereIn($this->getLocaleColumn(), $locales);
        });
    }

    /**
     * Vérifie si une colonne spécifique n'est PAS traduite pour une locale
     */
    public function scopeWhereColumnNotTranslated(Builder $query, string|callable $column, ?string $locale = null): Builder
    {
        $locales = $this->getLocalesForScope($locale, $query);

        return $query->whereHas($this->getTranslationsRelationName(), function ($q) use ($column, $locales) {
            if ($this->isScopeCallback($column)) {
                $column($q);
            } else {
                $q->whereNull($column);
            }
            $q->whereIn($this->getLocaleColumn(), $locales);
        });
    }

    /**
     * Vérifie si plusieurs colonnes sont traduites pour une locale
     */
    public function scopeWhereColumnsTranslated(Builder $query, array $columns, ?string $locale = null): Builder
    {
        $locales = $this->getLocalesForScope($locale, $query);

        return $query->whereHas($this->getTranslationsRelationName(), function ($q) use ($columns, $locales) {
            $q->whereIn($this->getLocaleColumn(), $locales);
            foreach ($columns as $column) {
                if ($this->isScopeCallback($column)) {
                    $column($q);
                } else {
                    $q->whereNotNull($column);
                }
            }
        });
    }

    /**
     * Vérifie si AU MOINS UNE des colonnes est traduite pour une locale
     */
    public function scopeWhereAnyColumnTranslated(Builder $query, array $columns, ?string $locale = null): Builder
    {
        $locales = $this->getLocalesForScope($locale, $query);

        return $query->whereHas($this->getTranslationsRelationName(), function ($q) use ($columns, $locales) {
            $q->whereIn($this->getLocaleColumn(), $locales)
                ->where(function ($subQ) use ($columns) {
                    foreach ($columns as $column) {
                        if ($this->isScopeCallback($column)) {
                            $subQ->orWhere(function ($nestedQ) use ($column) {
                                $column($nestedQ);
                            });
                        } else {
                            $subQ->orWhereNotNull($column);
                        }
                    }
                });
        });
    }

    /* ---------------- COUNT SCOPES ---------------- */

    /**
     * Compte le nombre de traductions disponibles pour chaque enregistrement
     */
    public function scopeWithTranslationCount(Builder $query): Builder
    {
        return $query->withCount($this->getTranslationsRelationName());
    }

    /**
     * Filtre les enregistrements ayant exactement N traductions
     */
    public function scopeHasExactlyTranslations(Builder $query, int $count): Builder
    {
        return $query->has($this->getTranslationsRelationName(), '=', $count);
    }

    /**
     * Filtre les enregistrements ayant au moins N traductions
     */
    public function scopeHasMinTranslations(Builder $query, int $count): Builder
    {
        return $query->has($this->getTranslationsRelationName(), '>=', $count);
    }

    /**
     * Filtre les enregistrements ayant au maximum N traductions
     */
    public function scopeHasMaxTranslations(Builder $query, int $count): Builder
    {
        return $query->has($this->getTranslationsRelationName(), '<=', $count);
    }
}
