<?php

namespace DbTranslatable\Concerns\Scopes;

use Illuminate\Database\Eloquent\Builder;


/**
 * Scopes de base pour les traductions
 * 
 * @method \Illuminate\Database\Eloquent\Builder whereT(string|callable $column, $operator = null, $value = null, $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder orWhereT(string|callable $column, $operator = null, $value = null, $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder whereNotT(string|callable $column, $operator = null, $value = null, $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder whereNullT(string|callable $column, $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder whereNotNullT(string|callable $column, $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder whereBetweenT(string|callable $column, array $values = [], ?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder whereNotBetweenT(string|callable $column, array $values = [], ?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder whereInT(string|callable $column, array $values = [], ?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder whereNotInT(string|callable $column, array $values = [], ?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder whereLikeT(string|callable $column, string $value = '', ?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder orderByT(string $column, string $direction = 'asc', ?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder latestT(string $column = 'created_at', ?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder oldestT(string $column = 'created_at', ?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder groupByT(string $column, ?string $locale = null)
 * 
 * @method \Illuminate\Database\Eloquent\Builder whereSmart(string|callable $column, $operator = null, $value = null, ?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder whereNotSmart(string|callable $column, $operator = null, $value = null, ?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder orWhereSmart(string|callable $column, $operator = null, $value = null, ?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder whereNullSmart(string|callable $column, ?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder whereNotNullSmart(string|callable $column, ?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder whereBetweenSmart(string|callable $column, array $values = [], ?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder whereInSmart(string|callable $column, array $values = [], ?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder whereLikeSmart(string|callable $column, string $value = '', ?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder orderBySmart(string $column, string $direction = 'asc', ?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder latestSmart(string $column = 'created_at', ?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder oldestSmart(string $column = 'created_at', ?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder groupBySmart(string $column, ?string $locale = null)
 * 
 * @internal
 */
trait HasTranslationBaseScopes
{
  use ConfigureScopes;

  /**
   * Scope générique pour les colonnes traduites (T).
   */
  public function scopeWhereT(
    Builder $query,
    string|callable $column,
    $operator = null,
    $value = null,
    $locale = null
  ): Builder {
    $locales = $this->getLocalesForScope($locale, $query);

    return $query->whereHas(
      $this->getTranslationsRelationName(),
      function ($q) use ($column, $operator, $value, $locales) {

        // ✅ CAS 1 : callable (nested where)
        if (is_callable($column)) {
          $column($q);
        }
        // ✅ CAS 2 : where classique
        else {
          [$value, $operator] = $this->normalizeTArgs($operator, $value);
          $q->where($column, $operator, $value);
        }

        $q->whereIn($this->getLocaleColumn(), $locales);
      }
    );
  }


  public function scopeOrWhereT(Builder $query, string|callable $column, $operator = null, $value = null, $locale = null): Builder
  {
    $locales = $this->getLocalesForScope($locale, $query);

    return $query->orWhereHas($this->getTranslationsRelationName(), function ($q) use ($column, $operator, $value, $locales) {
      if (is_callable($column)) {
        $column($q);
      } else {
        [$value, $operator] = $this->normalizeTArgs($operator, $value);
        $q->where($column, $operator, $value);
      }
      $q->whereIn($this->getLocaleColumn(), $locales);
    });
  }

  public function scopeWhereNotT(Builder $query, string|callable $column, $operator = null, $value = null, $locale = null): Builder
  {
    $locales = $this->getLocalesForScope($locale, $query);

    return $query->whereDoesntHave($this->getTranslationsRelationName(), function ($q) use ($column, $operator, $value, $locales) {
      if (is_callable($column)) {
        $column($q);
      } else {
        [$value, $operator] = $this->normalizeTArgs($operator, $value);
        $q->where($column, $operator, $value);
      }
      $q->whereIn($this->getLocaleColumn(), $locales);
    });
  }

  public function scopeOrWhereNotT(Builder $query, string|callable $column, $operator = null, $value = null, $locale = null): Builder
  {
    $locales = $this->getLocalesForScope($locale, $query);

    return $query->orWhereDoesntHave($this->getTranslationsRelationName(), function ($q) use ($column, $operator, $value, $locales) {
      if (is_callable($column)) {
        $column($q);
      } else {
        [$value, $operator] = $this->normalizeTArgs($operator, $value);
        $q->where($column, $operator, $value);
      }
      $q->whereIn($this->getLocaleColumn(), $locales);
    });
  }

  /**
   * Null / Not Null
   */
  public function scopeWhereNullT(Builder $query, string|callable $column, $locale = null): Builder
  {
    $locales = $this->getLocalesForScope($locale, $query);
    return $query->whereHas(
      $this->getTranslationsRelationName(),
      function ($q) use ($column, $locales) {
        if (is_callable($column)) {
          $column($q);
        } else {
          $q->whereNull($column);
        }
        $q->whereIn($this->getLocaleColumn(), $locales);
      }
    );
  }

  public function scopeWhereNotNullT(Builder $query, string|callable $column, $locale = null): Builder
  {
    $locales = $this->getLocalesForScope($locale, $query);
    return $query->whereHas(
      $this->getTranslationsRelationName(),
      function ($q) use ($column, $locales) {
        if (is_callable($column)) {
          $column($q);
        } else {
          $q->whereNotNull($column);
        }
        $q->whereIn($this->getLocaleColumn(), $locales);
      }
    );
  }

  public function scopeOrWhereNullT(Builder $query, string|callable $column, $locale = null): Builder
  {
    $locales = $this->getLocalesForScope($locale, $query);
    return $query->orWhereHas(
      $this->getTranslationsRelationName(),
      function ($q) use ($column, $locales) {
        if (is_callable($column)) {
          $column($q);
        } else {
          $q->whereNull($column);
        }
        $q->whereIn($this->getLocaleColumn(), $locales);
      }
    );
  }

  public function scopeOrWhereNotNullT(Builder $query, string|callable $column, $locale = null): Builder
  {
    $locales = $this->getLocalesForScope($locale, $query);
    return $query->orWhereHas(
      $this->getTranslationsRelationName(),
      function ($q) use ($column, $locales) {
        if (is_callable($column)) {
          $column($q);
        } else {
          $q->whereNotNull($column);
        }
        $q->whereIn($this->getLocaleColumn(), $locales);
      }
    );
  }

  /**
   * Between / Not Between
   */
  public function scopeWhereBetweenT(Builder $query, string|callable $column, array $values = [], ?string $locale = null): Builder
  {
    $locales = $this->getLocalesForScope($locale, $query);
    return $query->whereHas(
      $this->getTranslationsRelationName(),
      function ($q) use ($column, $values, $locales) {
        if (is_callable($column)) {
          $column($q);
        } else {
          $q->whereBetween($column, $values);
        }
        $q->whereIn($this->getLocaleColumn(), $locales);
      }
    );
  }

  public function scopeWhereNotBetweenT(Builder $query, string|callable $column, array $values = [], ?string $locale = null): Builder
  {
    $locales = $this->getLocalesForScope($locale, $query);
    return $query->whereHas(
      $this->getTranslationsRelationName(),
      function ($q) use ($column, $values, $locales) {
        if (is_callable($column)) {
          $column($q);
        } else {
          $q->whereNotBetween($column, $values);
        }
        $q->whereIn($this->getLocaleColumn(), $locales);
      }
    );
  }

  public function scopeOrWhereBetweenT(Builder $query, string|callable $column, array $values = [], ?string $locale = null): Builder
  {
    $locales = $this->getLocalesForScope($locale, $query);
    return $query->orWhereHas(
      $this->getTranslationsRelationName(),
      function ($q) use ($column, $values, $locales) {
        if (is_callable($column)) {
          $column($q);
        } else {
          $q->whereBetween($column, $values);
        }
        $q->whereIn($this->getLocaleColumn(), $locales);
      }
    );
  }

  public function scopeOrWhereNotBetweenT(Builder $query, string|callable $column, array $values = [], ?string $locale = null): Builder
  {
    $locales = $this->getLocalesForScope($locale, $query);
    return $query->orWhereHas(
      $this->getTranslationsRelationName(),
      function ($q) use ($column, $values, $locales) {
        if (is_callable($column)) {
          $column($q);
        } else {
          $q->whereNotBetween($column, $values);
        }
        $q->whereIn($this->getLocaleColumn(), $locales);
      }
    );
  }

  /* ---------------- WHERE IN / NOT IN ---------------- */

  public function scopeWhereInT(Builder $query, string|callable $column, array $values = [], ?string $locale = null): Builder
  {
    $locales = $this->getLocalesForScope($locale, $query);
    return $query->whereHas(
      $this->getTranslationsRelationName(),
      function ($q) use ($column, $values, $locales) {
        if (is_callable($column)) {
          $column($q);
        } else {
          $q->whereIn($column, $values);
        }
        $q->whereIn($this->getLocaleColumn(), $locales);
      }
    );
  }

  public function scopeWhereNotInT(Builder $query, string|callable $column, array $values = [], ?string $locale = null): Builder
  {
    $locales = $this->getLocalesForScope($locale, $query);
    return $query->whereHas(
      $this->getTranslationsRelationName(),
      function ($q) use ($column, $values, $locales) {
        if (is_callable($column)) {
          $column($q);
        } else {
          $q->whereNotIn($column, $values);
        }
        $q->whereIn($this->getLocaleColumn(), $locales);
      }
    );
  }

  public function scopeOrWhereInT(Builder $query, string|callable $column, array $values = [], ?string $locale = null): Builder
  {
    $locales = $this->getLocalesForScope($locale, $query);
    return $query->orWhereHas(
      $this->getTranslationsRelationName(),
      function ($q) use ($column, $values, $locales) {
        if (is_callable($column)) {
          $column($q);
        } else {
          $q->whereIn($column, $values);
        }
        $q->whereIn($this->getLocaleColumn(), $locales);
      }
    );
  }

  public function scopeOrWhereNotInT(Builder $query, string|callable $column, array $values = [], ?string $locale = null): Builder
  {
    $locales = $this->getLocalesForScope($locale, $query);
    return $query->orWhereHas(
      $this->getTranslationsRelationName(),
      function ($q) use ($column, $values, $locales) {
        if (is_callable($column)) {
          $column($q);
        } else {
          $q->whereNotIn($column, $values);
        }
        $q->whereIn($this->getLocaleColumn(), $locales);
      }
    );
  }

  /* ---------------- LIKE ---------------- */

  public function scopeWhereLikeT(Builder $query, string|callable $column, string $value = '', ?string $locale = null): Builder
  {
    $locales = $this->getLocalesForScope($locale, $query);
    return $query->whereHas(
      $this->getTranslationsRelationName(),
      function ($q) use ($column, $value, $locales) {
        if (is_callable($column)) {
          $column($q);
        } else {
          $q->where($column, 'LIKE', $value);
        }
        $q->whereIn($this->getLocaleColumn(), $locales);
      }
    );
  }

  public function scopeOrWhereLikeT(Builder $query, string|callable $column, string $value = '', ?string $locale = null): Builder
  {
    $locales = $this->getLocalesForScope($locale, $query);
    return $query->orWhereHas(
      $this->getTranslationsRelationName(),
      function ($q) use ($column, $value, $locales) {
        if (is_callable($column)) {
          $column($q);
        } else {
          $q->where($column, 'LIKE', $value);
        }
        $q->whereIn($this->getLocaleColumn(), $locales);
      }
    );
  }

  /* ---------------- LATEST / OLDEST (scopes temporels) ---------------- */

  public function scopeLatestT(Builder $query, string $column = 'created_at', ?string $locale = null): Builder
  {
    return $this->scopeOrderByT($query, $column, 'desc', $locale);
  }

  public function scopeOldestT(Builder $query, string $column = 'created_at', ?string $locale = null): Builder
  {
    return $this->scopeOrderByT($query, $column, 'asc', $locale);
  }

  /**
   * OrderBy translation avec support Fallback (Version Universelle SQLite/MySQL)
   */
  public function scopeOrderByT(Builder $query, string $column, string $direction = 'asc', ?string $locale = null): Builder
  {
    $locales = $this->getLocalesForScope($locale, $query);
    $translationTable = $this->translations()->getRelated()->getTable();
    $foreignKey = $this->getTranslationForeignKey();
    $localeCol = $this->getLocaleColumn();
    $parentTable = $this->getTable();

    // Construction du tri par priorité (CASE WHEN) pour remplacer FIELD()
    $cases = "";
    foreach ($locales as $index => $l) {
      $priority = $index + 1;
      $cases .= "WHEN {$localeCol} = '{$l}' THEN {$priority} ";
    }

    $subquery = function ($q) use ($translationTable, $foreignKey, $locales, $localeCol, $column, $parentTable, $cases) {
      $q->select($column)
        ->from($translationTable)
        ->whereColumn("{$translationTable}.{$foreignKey}", "{$parentTable}.id")
        ->whereIn("{$translationTable}.{$localeCol}", $locales)
        // On trie par la priorité définie dans le CASE, puis on prend la meilleure ligne
        ->orderByRaw("CASE {$cases} ELSE 999 END ASC")
        ->limit(1);
    };

    return $query->orderBy($subquery, $direction);
  }

  /**
   * GroupBy plus robuste avec subquery (évite les doublons)
   */
  public function scopeGroupByT(Builder $query, string $column, ?string $locale = null): Builder
  {
    $locales = $this->getLocalesForScope($locale, $query);
    $table = $this->getTable();
    $translationTable = $this->translations()->getRelated()->getTable();
    $foreignKey = $this->getTranslationForeignKey();
    $localeCol = $this->getLocaleColumn();

    // Construction du CASE WHEN pour la priorité des locales
    $cases = "";
    foreach ($locales as $index => $l) {
      $priority = $index + 1;
      $cases .= "WHEN {$localeCol} = ? THEN {$priority} ";
    }

    // On prépare les placeholders pour le WHERE IN
    $placeholders = implode(',', array_fill(0, count($locales), '?'));

    // Construction du SQL avec des placeholders (?) pour la sécurité
    $subquerySql = "(SELECT {$column} 
                   FROM {$translationTable} 
                   WHERE {$translationTable}.{$foreignKey} = {$table}.id 
                   AND {$translationTable}.{$localeCol} IN ({$placeholders})
                   ORDER BY CASE {$cases} ELSE 999 END ASC
                   LIMIT 1)";

    // Fusion des paramètres : locales pour le WHERE IN + locales pour le CASE WHEN
    $bindings = array_merge($locales, $locales);

    return $query->selectRaw("{$table}.*, {$subquerySql} as {$column}", $bindings)
      ->groupBy($column);
  }

  /* ---------------- SMART SCOPES ---------------- */

  public function scopeWhereSmart(Builder $query, string|callable $column, $operator = null, $value = null, ?string $locale = null): Builder
  {
    // Si c'est un callable, on délègue directement à whereT
    if (is_callable($column)) {
      return $this->scopeWhereT($query, $column, $operator, $value, $locale);
    }

    return $this->isTranslatableAttribute($column)
      ? $this->scopeWhereT($query, $column, $operator, $value, $locale)
      : $query->where($column, $operator, $value);
  }

  public function scopeWhereNotSmart(Builder $query, string|callable $column, $operator = null, $value = null, ?string $locale = null): Builder
  {
    // Si c'est un callable, on délègue directement à whereNotT
    if (is_callable($column)) {
      return $this->scopeWhereNotT($query, $column, $operator, $value, $locale);
    }

    if ($this->isTranslatableAttribute($column)) {
      return $this->scopeWhereNotT($query, $column, $operator, $value, $locale);
    }

    // Normalisation des arguments pour les colonnes non traduites
    [$value, $operator] = $this->normalizeTArgs($operator, $value);

    return $query->whereNot($column, $operator, $value);
  }

  public function scopeOrWhereSmart(Builder $query, string|callable $column, $operator = null, $value = null, ?string $locale = null): Builder
  {
    // Si c'est un callable, on délègue directement à orWhereT
    if (is_callable($column)) {
      return $this->scopeOrWhereT($query, $column, $operator, $value, $locale);
    }

    return $this->isTranslatableAttribute($column)
      ? $this->scopeOrWhereT($query, $column, $operator, $value, $locale)
      : $query->orWhere($column, $operator, $value);
  }

  public function scopeWhereNullSmart(Builder $query, string|callable $column, ?string $locale = null): Builder
  {
    if (is_callable($column)) {
      return $this->scopeWhereNullT($query, $column, $locale);
    }

    return $this->isTranslatableAttribute($column)
      ? $this->scopeWhereNullT($query, $column, $locale)
      : $query->whereNull($column);
  }

  public function scopeWhereNotNullSmart(Builder $query, string|callable $column, ?string $locale = null): Builder
  {
    if (is_callable($column)) {
      return $this->scopeWhereNotNullT($query, $column, $locale);
    }

    return $this->isTranslatableAttribute($column)
      ? $this->scopeWhereNotNullT($query, $column, $locale)
      : $query->whereNotNull($column);
  }

  public function scopeOrWhereNullSmart(Builder $query, string|callable $column, ?string $locale = null): Builder
  {
    if (is_callable($column)) {
      return $this->scopeOrWhereNullT($query, $column, $locale);
    }

    return $this->isTranslatableAttribute($column)
      ? $this->scopeOrWhereNullT($query, $column, $locale)
      : $query->orWhereNull($column);
  }

  public function scopeOrWhereNotNullSmart(Builder $query, string|callable $column, ?string $locale = null): Builder
  {
    if (is_callable($column)) {
      return $this->scopeOrWhereNotNullT($query, $column, $locale);
    }

    return $this->isTranslatableAttribute($column)
      ? $this->scopeOrWhereNotNullT($query, $column, $locale)
      : $query->orWhereNotNull($column);
  }

  public function scopeWhereBetweenSmart(Builder $query, string|callable $column, array $values = [], ?string $locale = null): Builder
  {
    if (is_callable($column)) {
      return $this->scopeWhereBetweenT($query, $column, $values, $locale);
    }

    return $this->isTranslatableAttribute($column)
      ? $this->scopeWhereBetweenT($query, $column, $values, $locale)
      : $query->whereBetween($column, $values);
  }

  public function scopeWhereNotBetweenSmart(Builder $query, string|callable $column, array $values = [], ?string $locale = null): Builder
  {
    if (is_callable($column)) {
      return $this->scopeWhereNotBetweenT($query, $column, $values, $locale);
    }

    return $this->isTranslatableAttribute($column)
      ? $this->scopeWhereNotBetweenT($query, $column, $values, $locale)
      : $query->whereNotBetween($column, $values);
  }

  public function scopeOrWhereBetweenSmart(Builder $query, string|callable $column, array $values = [], ?string $locale = null): Builder
  {
    if (is_callable($column)) {
      return $this->scopeOrWhereBetweenT($query, $column, $values, $locale);
    }

    return $this->isTranslatableAttribute($column)
      ? $this->scopeOrWhereBetweenT($query, $column, $values, $locale)
      : $query->orWhereBetween($column, $values);
  }

  public function scopeOrWhereNotBetweenSmart(Builder $query, string|callable $column, array $values = [], ?string $locale = null): Builder
  {
    if (is_callable($column)) {
      return $this->scopeOrWhereNotBetweenT($query, $column, $values, $locale);
    }

    return $this->isTranslatableAttribute($column)
      ? $this->scopeOrWhereNotBetweenT($query, $column, $values, $locale)
      : $query->orWhereNotBetween($column, $values);
  }

  public function scopeWhereInSmart(Builder $query, string|callable $column, array $values = [], ?string $locale = null): Builder
  {
    if (is_callable($column)) {
      return $this->scopeWhereInT($query, $column, $values, $locale);
    }

    return $this->isTranslatableAttribute($column)
      ? $this->scopeWhereInT($query, $column, $values, $locale)
      : $query->whereIn($column, $values);
  }

  public function scopeWhereNotInSmart(Builder $query, string|callable $column, array $values = [], ?string $locale = null): Builder
  {
    if (is_callable($column)) {
      return $this->scopeWhereNotInT($query, $column, $values, $locale);
    }

    return $this->isTranslatableAttribute($column)
      ? $this->scopeWhereNotInT($query, $column, $values, $locale)
      : $query->whereNotIn($column, $values);
  }

  public function scopeOrWhereInSmart(Builder $query, string|callable $column, array $values = [], ?string $locale = null): Builder
  {
    if (is_callable($column)) {
      return $this->scopeOrWhereInT($query, $column, $values, $locale);
    }

    return $this->isTranslatableAttribute($column)
      ? $this->scopeOrWhereInT($query, $column, $values, $locale)
      : $query->orWhereIn($column, $values);
  }

  public function scopeOrWhereNotInSmart(Builder $query, string|callable $column, array $values = [], ?string $locale = null): Builder
  {
    if (is_callable($column)) {
      return $this->scopeOrWhereNotInT($query, $column, $values, $locale);
    }

    return $this->isTranslatableAttribute($column)
      ? $this->scopeOrWhereNotInT($query, $column, $values, $locale)
      : $query->orWhereNotIn($column, $values);
  }

  public function scopeWhereLikeSmart(Builder $query, string|callable $column, string $value = '', ?string $locale = null): Builder
  {
    if (is_callable($column)) {
      return $this->scopeWhereLikeT($query, $column, $value, $locale);
    }

    return $this->isTranslatableAttribute($column)
      ? $this->scopeWhereLikeT($query, $column, $value, $locale)
      : $query->where($column, 'LIKE', $value);
  }

  public function scopeOrWhereLikeSmart(Builder $query, string|callable $column, string $value = '', ?string $locale = null): Builder
  {
    if (is_callable($column)) {
      return $this->scopeOrWhereLikeT($query, $column, $value, $locale);
    }

    return $this->isTranslatableAttribute($column)
      ? $this->scopeOrWhereLikeT($query, $column, $value, $locale)
      : $query->orWhere($column, 'LIKE', $value);
  }

  public function scopeOrderBySmart(Builder $query, string $column, string $direction = 'asc', ?string $locale = null): Builder
  {
    return $this->isTranslatableAttribute($column)
      ? $this->scopeOrderByT($query, $column, $direction, $locale)
      : $query->orderBy($column, $direction);
  }

  public function scopeLatestSmart(Builder $query, string $column = 'created_at', ?string $locale = null): Builder
  {
    return $this->isTranslatableAttribute($column)
      ? $this->scopeLatestT($query, $column, $locale)
      : $query->latest($column);
  }

  public function scopeOldestSmart(Builder $query, string $column = 'created_at', ?string $locale = null): Builder
  {
    return $this->isTranslatableAttribute($column)
      ? $this->scopeOldestT($query, $column, $locale)
      : $query->oldest($column);
  }

  public function scopeGroupBySmart(Builder $query, string $column, ?string $locale = null): Builder
  {
    return $this->isTranslatableAttribute($column)
      ? $this->scopeGroupByT($query, $column, $locale)
      : $query->groupBy($column);
  }

  /* ---------------- HELPERS ---------------- */

  protected function normalizeTArgs($operator, $value): array
  {
    if (func_num_args() === 1 || $value === null) {
      return [$operator, '='];
    }
    return [$value, $operator];
  }
}
