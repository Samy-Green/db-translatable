<?php

namespace DbTranslatable\Concerns\Scopes;

use Illuminate\Database\Eloquent\Builder;

/**
 * @internal
 */
trait HasTranslationBaseScopes
{
  /**
   * Scope générique pour les colonnes traduites (T).
   */
  public function scopeWhereT(Builder $query, $column, $operator = null, $value = null, $locale = null): Builder
  {
    [$value, $operator] = $this->normalizeTArgs($operator, $value);
    $locale = $locale ?? $this->localeResolver()->current();

    return $query->whereHas($this->getTranslationsRelationName(), function ($q) use ($column, $operator, $value, $locale) {
      $q->where($column, $operator, $value)
        ->where($this->getLocaleColumn(), $locale);
    });
  }

  public function scopeOrWhereT(Builder $query, $column, $operator = null, $value = null, $locale = null): Builder
  {
    [$value, $operator] = $this->normalizeTArgs($operator, $value);
    $locale = $locale ?? $this->localeResolver()->current();

    return $query->orWhereHas($this->getTranslationsRelationName(), function ($q) use ($column, $operator, $value, $locale) {
      $q->where($column, $operator, $value)
        ->where($this->getLocaleColumn(), $locale);
    });
  }

  public function scopeWhereNotT(Builder $query, $column, $operator = null, $value = null, $locale = null): Builder
  {
    [$value, $operator] = $this->normalizeTArgs($operator, $value);
    $locale = $locale ?? $this->localeResolver()->current();

    return $query->whereDoesntHave($this->getTranslationsRelationName(), function ($q) use ($column, $operator, $value, $locale) {
      $q->where($column, $operator, $value)
        ->where($this->getLocaleColumn(), $locale);
    });
  }

  public function scopeOrWhereNotT(Builder $query, $column, $operator = null, $value = null, $locale = null): Builder
  {
    [$value, $operator] = $this->normalizeTArgs($operator, $value);
    $locale = $locale ?? $this->localeResolver()->current();

    return $query->orWhereDoesntHave($this->getTranslationsRelationName(), function ($q) use ($column, $operator, $value, $locale) {
      $q->where($column, $operator, $value)
        ->where($this->getLocaleColumn(), $locale);
    });
  }

  /**
   * Null / Not Null
   */
  public function scopeWhereNullT(Builder $query, $column, $locale = null): Builder
  {
    $locale = $locale ?? $this->localeResolver()->current();
    return $query->whereHas($this->getTranslationsRelationName(), fn($q) => $q->whereNull($column)->where($this->getLocaleColumn(), $locale));
  }

  public function scopeWhereNotNullT(Builder $query, $column, $locale = null): Builder
  {
    $locale = $locale ?? $this->localeResolver()->current();
    return $query->whereHas($this->getTranslationsRelationName(), fn($q) => $q->whereNotNull($column)->where($this->getLocaleColumn(), $locale));
  }

  public function scopeOrWhereNullT(Builder $query, $column, $locale = null): Builder
  {
    $locale = $locale ?? $this->localeResolver()->current();
    return $query->orWhereHas($this->getTranslationsRelationName(), fn($q) => $q->whereNull($column)->where($this->getLocaleColumn(), $locale));
  }

  public function scopeOrWhereNotNullT(Builder $query, $column, $locale = null): Builder
  {
    $locale = $locale ?? $this->localeResolver()->current();
    return $query->orWhereHas($this->getTranslationsRelationName(), fn($q) => $q->whereNotNull($column)->where($this->getLocaleColumn(), $locale));
  }

  /**
   * Between / Not Between
   */
  public function scopeWhereBetweenT(Builder $query, string $column, array $values, ?string $locale = null): Builder
  {
    $locale = $locale ?? $this->localeResolver()->current();
    return $query->whereHas($this->getTranslationsRelationName(), fn($q) => $q->whereBetween($column, $values)->where($this->getLocaleColumn(), $locale));
  }

  /**
   * OrderBy translation
   */
  public function scopeOrderByT(Builder $query, string $column, string $direction = 'asc', ?string $locale = null): Builder
  {
    $locale = $locale ?? $this->localeResolver()->current();
    $table = $this->getTable();
    $translationTable = $this->translations()->getRelated()->getTable();
    $foreignKey = $this->getTranslationForeignKey();

    return $query->leftJoin($translationTable, function ($join) use ($table, $translationTable, $foreignKey, $locale) {
      $join->on("{$table}.id", '=', "{$translationTable}.{$foreignKey}")
        ->where("{$translationTable}.{$this->getLocaleColumn()}", '=', $locale);
    })
      ->select("{$table}.*") // On ne veut que les colonnes du modèle principal
      ->groupBy("{$table}.id") // Sécurité anti-doublons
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

  /* ---------------- HELPER ---------------- */
  protected function normalizeTArgs($operator, $value): array
  {
    if (func_num_args() === 1 || $value === null) {
      return [$operator, '='];
    }
    return [$value, $operator];
  }
}
