<?php

namespace DbTranslatable\Concerns\Scopes;

use Illuminate\Database\Eloquent\Builder;

/**
 * @internal
 */
trait HasTranslationScopes
{
  use HasTranslationBaseScopes;

  public function scopeWhereAnyT(Builder $query, array $columns, $operator = null, $value = null, $locale = null): Builder
  {
    $locale = $locale ?? $this->localeResolver()->current();
    return $query->where(function ($q) use ($columns, $operator, $value, $locale) {
      foreach ($columns as $col) {
        $q->orWhereT($col, $operator, $value, $locale);
      }
    });
  }

  public function scopeWhereAnySmart(Builder $query, array $columns, $operator = null, $value = null, $locale = null): Builder
  {
    return $query->where(function ($q) use ($columns, $operator, $value, $locale) {
      foreach ($columns as $col) {
        $q->orWhereSmart($col, $operator, $value, $locale);
      }
    });
  }
}
