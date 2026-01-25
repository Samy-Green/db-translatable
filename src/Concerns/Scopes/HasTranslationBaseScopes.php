<?php

namespace DbTranslatable\Concerns\Scopes;

use Illuminate\Database\Eloquent\Builder;

/**
 * @internal
 */
trait HasTranslationBaseScopes
{
  /**
   * Résout la liste des locales à interroger (Locale cible + Fallbacks si activé).
   */
  protected function getLocalesForScope(?string $locale): array
  {
    $current = $locale ?? $this->localeResolver()->current();

    // Si la config interdit les fallbacks dans les scopes, on reste sur la locale unique
    if (!config('db-translatable.eloquent.use_fallback_in_scopes', false)) {
      return [$current];
    }

    // On fusionne la locale actuelle avec sa cascade de replis
    return array_unique(array_merge(
      [$current],
      $this->localeResolver()->fallbacksFor($current)
    ));
  }

  /**
   * Scope générique pour les colonnes traduites (T).
   */
  public function scopeWhereT(Builder $query, $column, $operator = null, $value = null, $locale = null): Builder
  {
    [$value, $operator] = $this->normalizeTArgs($operator, $value);
    $locales = $this->getLocalesForScope($locale);

    return $query->whereHas($this->getTranslationsRelationName(), function ($q) use ($column, $operator, $value, $locales) {
      $q->where($column, $operator, $value)
        ->whereIn($this->getLocaleColumn(), $locales);
    });
  }

  public function scopeOrWhereT(Builder $query, $column, $operator = null, $value = null, $locale = null): Builder
  {
    [$value, $operator] = $this->normalizeTArgs($operator, $value);
    $locales = $this->getLocalesForScope($locale);

    return $query->orWhereHas($this->getTranslationsRelationName(), function ($q) use ($column, $operator, $value, $locales) {
      $q->where($column, $operator, $value)
        ->whereIn($this->getLocaleColumn(), $locales);
    });
  }

  public function scopeWhereNotT(Builder $query, $column, $operator = null, $value = null, $locale = null): Builder
  {
    [$value, $operator] = $this->normalizeTArgs($operator, $value);
    $locales = $this->getLocalesForScope($locale);

    return $query->whereDoesntHave($this->getTranslationsRelationName(), function ($q) use ($column, $operator, $value, $locales) {
      $q->where($column, $operator, $value)
        ->whereIn($this->getLocaleColumn(), $locales);
    });
  }

  public function scopeOrWhereNotT(Builder $query, $column, $operator = null, $value = null, $locale = null): Builder
  {
    [$value, $operator] = $this->normalizeTArgs($operator, $value);
    $locales = $this->getLocalesForScope($locale);

    return $query->orWhereDoesntHave($this->getTranslationsRelationName(), function ($q) use ($column, $operator, $value, $locales) {
      $q->where($column, $operator, $value)
        ->whereIn($this->getLocaleColumn(), $locales);
    });
  }

  /**
   * Null / Not Null
   */
  public function scopeWhereNullT(Builder $query, $column, $locale = null): Builder
  {
    $locales = $this->getLocalesForScope($locale);
    return $query->whereHas(
      $this->getTranslationsRelationName(),
      fn($q) =>
      $q->whereNull($column)->whereIn($this->getLocaleColumn(), $locales)
    );
  }

  public function scopeWhereNotNullT(Builder $query, $column, $locale = null): Builder
  {
    $locales = $this->getLocalesForScope($locale);
    return $query->whereHas(
      $this->getTranslationsRelationName(),
      fn($q) =>
      $q->whereNotNull($column)->whereIn($this->getLocaleColumn(), $locales)
    );
  }

  /**
   * Between / Not Between
   */
  public function scopeWhereBetweenT(Builder $query, string $column, array $values, ?string $locale = null): Builder
  {
    $locales = $this->getLocalesForScope($locale);
    return $query->whereHas(
      $this->getTranslationsRelationName(),
      fn($q) =>
      $q->whereBetween($column, $values)->whereIn($this->getLocaleColumn(), $locales)
    );
  }

  /**
   * OrderBy translation avec support Fallback (Simplifié)
   */
  public function scopeOrderByT(Builder $query, string $column, string $direction = 'asc', ?string $locale = null): Builder
  {
    $locales = $this->getLocalesForScope($locale);
    $table = $this->getTable();
    $translationTable = $this->translations()->getRelated()->getTable();
    $foreignKey = $this->getTranslationForeignKey();
    $localeCol = $this->getLocaleColumn();

    return $query->leftJoin($translationTable, function ($join) use ($table, $translationTable, $foreignKey, $locales, $localeCol) {
      $join->on("{$table}.id", '=', "{$translationTable}.{$foreignKey}")
        ->whereIn("{$translationTable}.{$localeCol}", $locales);
    })
      ->select("{$table}.*")
      ->groupBy("{$table}.id")
      ->orderBy("{$translationTable}.{$column}", $direction);
  }

  /* ---------------- SMART SCOPES ---------------- */

  public function scopeWhereSmart(Builder $query, string $column, $operator = null, $value = null, ?string $locale = null): Builder
  {
    return $this->isTranslatableAttribute($column)
      ? $this->scopeWhereT($query, $column, $operator, $value, $locale)
      : $query->where($column, $operator, $value);
  }

  public function scopeWhereNotSmart(Builder $query, string $column, $operator = null, $value = null, ?string $locale = null): Builder
  {
    return $this->isTranslatableAttribute($column)
      ? $this->scopeWhereNotT($query, $column, $operator, $value, $locale)
      : $query->where($column, '!=', $value);
  }

  public function scopeOrWhereSmart(Builder $query, string $column, $operator = null, $value = null, ?string $locale = null): Builder
  {
    return $this->isTranslatableAttribute($column)
      ? $this->scopeOrWhereT($query, $column, $operator, $value, $locale)
      : $query->orWhere($column, $operator, $value);
  }

  public function scopeWhereBetweenSmart(Builder $query, string $column, array $values, ?string $locale = null): Builder
  {
    return $this->isTranslatableAttribute($column)
      ? $this->scopeWhereBetweenT($query, $column, $values, $locale)
      : $query->whereBetween($column, $values);
  }

  public function scopeOrderBySmart(Builder $query, string $column, string $direction = 'asc', ?string $locale = null): Builder
  {
    return $this->isTranslatableAttribute($column)
      ? $this->scopeOrderByT($query, $column, $direction, $locale)
      : $query->orderBy($column, $direction);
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
