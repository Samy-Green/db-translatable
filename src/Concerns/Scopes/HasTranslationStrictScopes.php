<?php

namespace DbTranslatable\Concerns\Scopes;

use Illuminate\Database\Eloquent\Builder;

/**
 * Scopes stricts (sans fallback) pour les traductions
 *
 * @method \Illuminate\Database\Eloquent\Builder whereStrictT(string|callable $column, $operator = null, $value = null, $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder orWhereStrictT(string|callable $column, $operator = null, $value = null, $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder whereNotStrictT(string|callable $column, $operator = null, $value = null, $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder whereNullStrictT(string|callable $column, $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder whereNotNullStrictT(string|callable $column, $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder whereBetweenStrictT(string|callable $column, array $values = [], ?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder whereInStrictT(string|callable $column, array $values = [], ?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder whereLikeStrictT(string|callable $column, string $value = '', ?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder searchStrictT(string|callable $column, string $search = '', ?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder orderByStrictT(string $column, string $direction = 'asc', ?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder latestStrictT(string $column = 'created_at', ?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder oldestStrictT(string $column = 'created_at', ?string $locale = null)
 *
 * @method \Illuminate\Database\Eloquent\Builder whereStrictSmart(string|callable $column, $operator = null, $value = null, ?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder whereNotStrictSmart(string|callable $column, $operator = null, $value = null, ?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder orderByStrictSmart(string $column, string $direction = 'asc', ?string $locale = null)
 *
 * @internal description
 */
trait HasTranslationStrictScopes
{
    /**
     * Résout la locale stricte (jamais de repli) :
     * paramètre explicite > forLocale() > locale courante.
     */
    protected function getStrictLocale(?string $locale, ?Builder $query = null): string
    {
        return $this->getScopeBaseLocale($locale, $query);
    }

    /* ---------------- WHERE STRICT ---------------- */

    public function scopeWhereStrictT(Builder $query, string|callable $column, $operator = null, $value = null, $locale = null): Builder
    {
        $locale = $this->getStrictLocale($locale, $query);

        return $query->whereHas($this->getTranslationsRelationName(), function ($q) use ($column, $operator, $value, $locale) {
            if ($this->isScopeCallback($column)) {
                $column($q);
            } else {
                [$value, $operator] = $this->normalizeTArgs($operator, $value);
                $q->where($column, $operator, $value);
            }
            $q->where($this->getLocaleColumn(), $locale);
        });
    }

    public function scopeOrWhereStrictT(Builder $query, string|callable $column, $operator = null, $value = null, $locale = null): Builder
    {
        $locale = $this->getStrictLocale($locale, $query);

        return $query->orWhereHas($this->getTranslationsRelationName(), function ($q) use ($column, $operator, $value, $locale) {
            if ($this->isScopeCallback($column)) {
                $column($q);
            } else {
                [$value, $operator] = $this->normalizeTArgs($operator, $value);
                $q->where($column, $operator, $value);
            }
            $q->where($this->getLocaleColumn(), $locale);
        });
    }

    public function scopeWhereNotStrictT(Builder $query, string|callable $column, $operator = null, $value = null, $locale = null): Builder
    {
        $locale = $this->getStrictLocale($locale, $query);

        return $query->whereDoesntHave($this->getTranslationsRelationName(), function ($q) use ($column, $operator, $value, $locale) {
            if ($this->isScopeCallback($column)) {
                $column($q);
            } else {
                [$value, $operator] = $this->normalizeTArgs($operator, $value);
                $q->where($column, $operator, $value);
            }
            $q->where($this->getLocaleColumn(), $locale);
        });
    }

    public function scopeOrWhereNotStrictT(Builder $query, string|callable $column, $operator = null, $value = null, $locale = null): Builder
    {
        $locale = $this->getStrictLocale($locale, $query);

        return $query->orWhereDoesntHave($this->getTranslationsRelationName(), function ($q) use ($column, $operator, $value, $locale) {
            if ($this->isScopeCallback($column)) {
                $column($q);
            } else {
                [$value, $operator] = $this->normalizeTArgs($operator, $value);
                $q->where($column, $operator, $value);
            }
            $q->where($this->getLocaleColumn(), $locale);
        });
    }

    /* ---------------- NULL / NOT NULL STRICT ---------------- */

    public function scopeWhereNullStrictT(Builder $query, string|callable $column, $locale = null): Builder
    {
        $locale = $this->getStrictLocale($locale, $query);

        return $query->whereHas($this->getTranslationsRelationName(), function ($q) use ($column, $locale) {
            if ($this->isScopeCallback($column)) {
                $column($q);
            } else {
                $q->whereNull($column);
            }
            $q->where($this->getLocaleColumn(), $locale);
        });
    }

    public function scopeWhereNotNullStrictT(Builder $query, string|callable $column, $locale = null): Builder
    {
        $locale = $this->getStrictLocale($locale, $query);

        return $query->whereHas($this->getTranslationsRelationName(), function ($q) use ($column, $locale) {
            if ($this->isScopeCallback($column)) {
                $column($q);
            } else {
                $q->whereNotNull($column);
            }
            $q->where($this->getLocaleColumn(), $locale);
        });
    }

    public function scopeOrWhereNullStrictT(Builder $query, string|callable $column, $locale = null): Builder
    {
        $locale = $this->getStrictLocale($locale, $query);

        return $query->orWhereHas($this->getTranslationsRelationName(), function ($q) use ($column, $locale) {
            if ($this->isScopeCallback($column)) {
                $column($q);
            } else {
                $q->whereNull($column);
            }
            $q->where($this->getLocaleColumn(), $locale);
        });
    }

    public function scopeOrWhereNotNullStrictT(Builder $query, string|callable $column, $locale = null): Builder
    {
        $locale = $this->getStrictLocale($locale, $query);

        return $query->orWhereHas($this->getTranslationsRelationName(), function ($q) use ($column, $locale) {
            if ($this->isScopeCallback($column)) {
                $column($q);
            } else {
                $q->whereNotNull($column);
            }
            $q->where($this->getLocaleColumn(), $locale);
        });
    }

    /* ---------------- BETWEEN STRICT ---------------- */

    public function scopeWhereBetweenStrictT(Builder $query, string|callable $column, array $values = [], ?string $locale = null): Builder
    {
        $locale = $this->getStrictLocale($locale, $query);

        return $query->whereHas($this->getTranslationsRelationName(), function ($q) use ($column, $values, $locale) {
            if ($this->isScopeCallback($column)) {
                $column($q);
            } else {
                $q->whereBetween($column, $values);
            }
            $q->where($this->getLocaleColumn(), $locale);
        });
    }

    public function scopeWhereNotBetweenStrictT(Builder $query, string|callable $column, array $values = [], ?string $locale = null): Builder
    {
        $locale = $this->getStrictLocale($locale, $query);

        return $query->whereHas($this->getTranslationsRelationName(), function ($q) use ($column, $values, $locale) {
            if ($this->isScopeCallback($column)) {
                $column($q);
            } else {
                $q->whereNotBetween($column, $values);
            }
            $q->where($this->getLocaleColumn(), $locale);
        });
    }

    public function scopeOrWhereBetweenStrictT(Builder $query, string|callable $column, array $values = [], ?string $locale = null): Builder
    {
        $locale = $this->getStrictLocale($locale, $query);

        return $query->orWhereHas($this->getTranslationsRelationName(), function ($q) use ($column, $values, $locale) {
            if ($this->isScopeCallback($column)) {
                $column($q);
            } else {
                $q->whereBetween($column, $values);
            }
            $q->where($this->getLocaleColumn(), $locale);
        });
    }

    public function scopeOrWhereNotBetweenStrictT(Builder $query, string|callable $column, array $values = [], ?string $locale = null): Builder
    {
        $locale = $this->getStrictLocale($locale, $query);

        return $query->orWhereHas($this->getTranslationsRelationName(), function ($q) use ($column, $values, $locale) {
            if ($this->isScopeCallback($column)) {
                $column($q);
            } else {
                $q->whereNotBetween($column, $values);
            }
            $q->where($this->getLocaleColumn(), $locale);
        });
    }

    /* ---------------- WHERE IN STRICT ---------------- */

    public function scopeWhereInStrictT(Builder $query, string|callable $column, array $values = [], ?string $locale = null): Builder
    {
        $locale = $this->getStrictLocale($locale, $query);

        return $query->whereHas($this->getTranslationsRelationName(), function ($q) use ($column, $values, $locale) {
            if ($this->isScopeCallback($column)) {
                $column($q);
            } else {
                $q->whereIn($column, $values);
            }
            $q->where($this->getLocaleColumn(), $locale);
        });
    }

    public function scopeWhereNotInStrictT(Builder $query, string|callable $column, array $values = [], ?string $locale = null): Builder
    {
        $locale = $this->getStrictLocale($locale, $query);

        return $query->whereHas($this->getTranslationsRelationName(), function ($q) use ($column, $values, $locale) {
            if ($this->isScopeCallback($column)) {
                $column($q);
            } else {
                $q->whereNotIn($column, $values);
            }
            $q->where($this->getLocaleColumn(), $locale);
        });
    }

    public function scopeOrWhereInStrictT(Builder $query, string|callable $column, array $values = [], ?string $locale = null): Builder
    {
        $locale = $this->getStrictLocale($locale, $query);

        return $query->orWhereHas($this->getTranslationsRelationName(), function ($q) use ($column, $values, $locale) {
            if ($this->isScopeCallback($column)) {
                $column($q);
            } else {
                $q->whereIn($column, $values);
            }
            $q->where($this->getLocaleColumn(), $locale);
        });
    }

    public function scopeOrWhereNotInStrictT(Builder $query, string|callable $column, array $values = [], ?string $locale = null): Builder
    {
        $locale = $this->getStrictLocale($locale, $query);

        return $query->orWhereHas($this->getTranslationsRelationName(), function ($q) use ($column, $values, $locale) {
            if ($this->isScopeCallback($column)) {
                $column($q);
            } else {
                $q->whereNotIn($column, $values);
            }
            $q->where($this->getLocaleColumn(), $locale);
        });
    }

    /* ---------------- LIKE STRICT ---------------- */

    public function scopeWhereLikeStrictT(Builder $query, string|callable $column, string $value = '', ?string $locale = null): Builder
    {
        $locale = $this->getStrictLocale($locale, $query);

        return $query->whereHas($this->getTranslationsRelationName(), function ($q) use ($column, $value, $locale) {
            if ($this->isScopeCallback($column)) {
                $column($q);
            } else {
                $q->where($column, 'LIKE', $value);
            }
            $q->where($this->getLocaleColumn(), $locale);
        });
    }

    public function scopeOrWhereLikeStrictT(Builder $query, string|callable $column, string $value = '', ?string $locale = null): Builder
    {
        $locale = $this->getStrictLocale($locale, $query);

        return $query->orWhereHas($this->getTranslationsRelationName(), function ($q) use ($column, $value, $locale) {
            if ($this->isScopeCallback($column)) {
                $column($q);
            } else {
                $q->where($column, 'LIKE', $value);
            }
            $q->where($this->getLocaleColumn(), $locale);
        });
    }

    /* ---------------- SEARCH STRICT ---------------- */

    public function scopeSearchStrictT(Builder $query, string|callable $column, string $search = '', ?string $locale = null): Builder
    {
        $locale = $this->getStrictLocale($locale, $query);
        $searchTerm = '%' . $search . '%';

        return $query->whereHas($this->getTranslationsRelationName(), function ($q) use ($column, $searchTerm, $locale) {
            if ($this->isScopeCallback($column)) {
                $column($q);
            } else {
                $q->where($column, 'LIKE', $searchTerm);
            }
            $q->where($this->getLocaleColumn(), $locale);
        });
    }

    /* ---------------- ORDER BY STRICT ---------------- */

    public function scopeOrderByStrictT(Builder $query, string $column, string $direction = 'asc', ?string $locale = null): Builder
    {
        $locale = $this->getStrictLocale($locale, $query);

        return $query->orderBy($this->translatedValueSubquery($query, $column, [$locale]), $direction);
    }

    /* ---------------- GROUP BY STRICT ---------------- */

    public function scopeGroupByStrictT(Builder $query, string $column, ?string $locale = null): Builder
    {
        $locale = $this->getStrictLocale($locale, $query);

        return $this->groupByTranslatedValue($query, $column, [$locale]);
    }

    /* ---------------- LATEST / OLDEST STRICT ---------------- */

    public function scopeLatestStrictT(Builder $query, string $column = 'created_at', ?string $locale = null): Builder
    {
        return $this->scopeOrderByStrictT($query, $column, 'desc', $locale);
    }

    public function scopeOldestStrictT(Builder $query, string $column = 'created_at', ?string $locale = null): Builder
    {
        return $this->scopeOrderByStrictT($query, $column, 'asc', $locale);
    }

    /* ---------------- SMART STRICT SCOPES ---------------- */

    public function scopeWhereStrictSmart(Builder $query, string|callable $column, $operator = null, $value = null, ?string $locale = null): Builder
    {
        if ($this->isScopeCallback($column)) {
            return $this->scopeWhereStrictT($query, $column, $operator, $value, $locale);
        }

        return $this->isTranslatableAttribute($column)
            ? $this->scopeWhereStrictT($query, $column, $operator, $value, $locale)
            : $query->where($column, $operator, $value);
    }

    public function scopeWhereNotStrictSmart(Builder $query, string|callable $column, $operator = null, $value = null, ?string $locale = null): Builder
    {
        if ($this->isScopeCallback($column)) {
            return $this->scopeWhereNotStrictT($query, $column, $operator, $value, $locale);
        }

        if ($this->isTranslatableAttribute($column)) {
            return $this->scopeWhereNotStrictT($query, $column, $operator, $value, $locale);
        }

        [$value, $operator] = $this->normalizeTArgs($operator, $value);
        return $query->whereNot($column, $operator, $value);
    }

    public function scopeOrWhereStrictSmart(Builder $query, string|callable $column, $operator = null, $value = null, ?string $locale = null): Builder
    {
        if ($this->isScopeCallback($column)) {
            return $this->scopeOrWhereStrictT($query, $column, $operator, $value, $locale);
        }

        return $this->isTranslatableAttribute($column)
            ? $this->scopeOrWhereStrictT($query, $column, $operator, $value, $locale)
            : $query->orWhere($column, $operator, $value);
    }

    public function scopeWhereNullStrictSmart(Builder $query, string|callable $column, ?string $locale = null): Builder
    {
        if ($this->isScopeCallback($column)) {
            return $this->scopeWhereNullStrictT($query, $column, $locale);
        }

        return $this->isTranslatableAttribute($column)
            ? $this->scopeWhereNullStrictT($query, $column, $locale)
            : $query->whereNull($column);
    }

    public function scopeWhereNotNullStrictSmart(Builder $query, string|callable $column, ?string $locale = null): Builder
    {
        if ($this->isScopeCallback($column)) {
            return $this->scopeWhereNotNullStrictT($query, $column, $locale);
        }

        return $this->isTranslatableAttribute($column)
            ? $this->scopeWhereNotNullStrictT($query, $column, $locale)
            : $query->whereNotNull($column);
    }

    public function scopeOrWhereNullStrictSmart(Builder $query, string|callable $column, ?string $locale = null): Builder
    {
        if ($this->isScopeCallback($column)) {
            return $this->scopeOrWhereNullStrictT($query, $column, $locale);
        }

        return $this->isTranslatableAttribute($column)
            ? $this->scopeOrWhereNullStrictT($query, $column, $locale)
            : $query->orWhereNull($column);
    }

    public function scopeOrWhereNotNullStrictSmart(Builder $query, string|callable $column, ?string $locale = null): Builder
    {
        if ($this->isScopeCallback($column)) {
            return $this->scopeOrWhereNotNullStrictT($query, $column, $locale);
        }

        return $this->isTranslatableAttribute($column)
            ? $this->scopeOrWhereNotNullStrictT($query, $column, $locale)
            : $query->orWhereNotNull($column);
    }

    public function scopeWhereBetweenStrictSmart(Builder $query, string|callable $column, array $values = [], ?string $locale = null): Builder
    {
        if ($this->isScopeCallback($column)) {
            return $this->scopeWhereBetweenStrictT($query, $column, $values, $locale);
        }

        return $this->isTranslatableAttribute($column)
            ? $this->scopeWhereBetweenStrictT($query, $column, $values, $locale)
            : $query->whereBetween($column, $values);
    }

    public function scopeWhereNotBetweenStrictSmart(Builder $query, string|callable $column, array $values = [], ?string $locale = null): Builder
    {
        if ($this->isScopeCallback($column)) {
            return $this->scopeWhereNotBetweenStrictT($query, $column, $values, $locale);
        }

        return $this->isTranslatableAttribute($column)
            ? $this->scopeWhereNotBetweenStrictT($query, $column, $values, $locale)
            : $query->whereNotBetween($column, $values);
    }

    public function scopeOrWhereBetweenStrictSmart(Builder $query, string|callable $column, array $values = [], ?string $locale = null): Builder
    {
        if ($this->isScopeCallback($column)) {
            return $this->scopeOrWhereBetweenStrictT($query, $column, $values, $locale);
        }

        return $this->isTranslatableAttribute($column)
            ? $this->scopeOrWhereBetweenStrictT($query, $column, $values, $locale)
            : $query->orWhereBetween($column, $values);
    }

    public function scopeOrWhereNotBetweenStrictSmart(Builder $query, string|callable $column, array $values = [], ?string $locale = null): Builder
    {
        if ($this->isScopeCallback($column)) {
            return $this->scopeOrWhereNotBetweenStrictT($query, $column, $values, $locale);
        }

        return $this->isTranslatableAttribute($column)
            ? $this->scopeOrWhereNotBetweenStrictT($query, $column, $values, $locale)
            : $query->orWhereNotBetween($column, $values);
    }

    public function scopeWhereInStrictSmart(Builder $query, string|callable $column, array $values = [], ?string $locale = null): Builder
    {
        if ($this->isScopeCallback($column)) {
            return $this->scopeWhereInStrictT($query, $column, $values, $locale);
        }

        return $this->isTranslatableAttribute($column)
            ? $this->scopeWhereInStrictT($query, $column, $values, $locale)
            : $query->whereIn($column, $values);
    }

    public function scopeWhereNotInStrictSmart(Builder $query, string|callable $column, array $values = [], ?string $locale = null): Builder
    {
        if ($this->isScopeCallback($column)) {
            return $this->scopeWhereNotInStrictT($query, $column, $values, $locale);
        }

        return $this->isTranslatableAttribute($column)
            ? $this->scopeWhereNotInStrictT($query, $column, $values, $locale)
            : $query->whereNotIn($column, $values);
    }

    public function scopeOrWhereInStrictSmart(Builder $query, string|callable $column, array $values = [], ?string $locale = null): Builder
    {
        if ($this->isScopeCallback($column)) {
            return $this->scopeOrWhereInStrictT($query, $column, $values, $locale);
        }

        return $this->isTranslatableAttribute($column)
            ? $this->scopeOrWhereInStrictT($query, $column, $values, $locale)
            : $query->orWhereIn($column, $values);
    }

    public function scopeOrWhereNotInStrictSmart(Builder $query, string|callable $column, array $values = [], ?string $locale = null): Builder
    {
        if ($this->isScopeCallback($column)) {
            return $this->scopeOrWhereNotInStrictT($query, $column, $values, $locale);
        }

        return $this->isTranslatableAttribute($column)
            ? $this->scopeOrWhereNotInStrictT($query, $column, $values, $locale)
            : $query->orWhereNotIn($column, $values);
    }

    public function scopeWhereLikeStrictSmart(Builder $query, string|callable $column, string $value = '', ?string $locale = null): Builder
    {
        if ($this->isScopeCallback($column)) {
            return $this->scopeWhereLikeStrictT($query, $column, $value, $locale);
        }

        return $this->isTranslatableAttribute($column)
            ? $this->scopeWhereLikeStrictT($query, $column, $value, $locale)
            : $query->where($column, 'LIKE', $value);
    }

    public function scopeOrWhereLikeStrictSmart(Builder $query, string|callable $column, string $value = '', ?string $locale = null): Builder
    {
        if ($this->isScopeCallback($column)) {
            return $this->scopeOrWhereLikeStrictT($query, $column, $value, $locale);
        }

        return $this->isTranslatableAttribute($column)
            ? $this->scopeOrWhereLikeStrictT($query, $column, $value, $locale)
            : $query->orWhere($column, 'LIKE', $value);
    }

    public function scopeSearchStrictSmart(Builder $query, string|callable $column, string $search = '', ?string $locale = null): Builder
    {
        if ($this->isScopeCallback($column)) {
            return $this->scopeSearchStrictT($query, $column, $search, $locale);
        }

        return $this->isTranslatableAttribute($column)
            ? $this->scopeSearchStrictT($query, $column, $search, $locale)
            : $query->where($column, 'LIKE', '%' . $search . '%');
    }

    public function scopeOrderByStrictSmart(Builder $query, string $column, string $direction = 'asc', ?string $locale = null): Builder
    {
        return $this->isTranslatableAttribute($column)
            ? $this->scopeOrderByStrictT($query, $column, $direction, $locale)
            : $query->orderBy($column, $direction);
    }

    public function scopeGroupByStrictSmart(Builder $query, string $column, ?string $locale = null): Builder
    {
        return $this->isTranslatableAttribute($column)
            ? $this->scopeGroupByStrictT($query, $column, $locale)
            : $query->groupBy($column);
    }

    public function scopeLatestStrictSmart(Builder $query, string $column = 'created_at', ?string $locale = null): Builder
    {
        return $this->isTranslatableAttribute($column)
            ? $this->scopeLatestStrictT($query, $column, $locale)
            : $query->latest($column);
    }

    public function scopeOldestStrictSmart(Builder $query, string $column = 'created_at', ?string $locale = null): Builder
    {
        return $this->isTranslatableAttribute($column)
            ? $this->scopeOldestStrictT($query, $column, $locale)
            : $query->oldest($column);
    }
}
