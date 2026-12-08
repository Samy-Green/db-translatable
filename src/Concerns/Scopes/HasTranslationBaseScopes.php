<?php

namespace DbTranslatable\Concerns\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Expression;

/**
 * Scopes de base pour les traductions
 *
 * @method \Illuminate\Database\Eloquent\Builder whereT(string|callable $column, $operator = null, $value = null, $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder orWhereT(string|callable $column, $operator = null, $value = null, $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder whereNotT(string|callable $column, $operator = null, $value = null, $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder orWhereNotT(string|callable $column, $operator = null, $value = null, $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder whereNullT(string|callable $column, $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder whereNotNullT(string|callable $column, $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder orWhereNullT(string|callable $column, $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder orWhereNotNullT(string|callable $column, $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder whereBetweenT(string|callable $column, array $values = [], ?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder whereNotBetweenT(string|callable $column, array $values = [], ?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder orWhereBetweenT(string|callable $column, array $values = [], ?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder orWhereNotBetweenT(string|callable $column, array $values = [], ?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder whereInT(string|callable $column, array $values = [], ?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder whereNotInT(string|callable $column, array $values = [], ?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder orWhereInT(string|callable $column, array $values = [], ?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder orWhereNotInT(string|callable $column, array $values = [], ?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder whereLikeT(string|callable $column, string $value = '', ?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder orWhereLikeT(string|callable $column, string $value = '', ?string $locale = null)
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
 * @method \Illuminate\Database\Eloquent\Builder orWhereNullSmart(string|callable $column, ?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder orWhereNotNullSmart(string|callable $column, ?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder whereBetweenSmart(string|callable $column, array $values = [], ?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder whereNotBetweenSmart(string|callable $column, array $values = [], ?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder orWhereBetweenSmart(string|callable $column, array $values = [], ?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder orWhereNotBetweenSmart(string|callable $column, array $values = [], ?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder whereInSmart(string|callable $column, array $values = [], ?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder whereNotInSmart(string|callable $column, array $values = [], ?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder orWhereInSmart(string|callable $column, array $values = [], ?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder orWhereNotInSmart(string|callable $column, array $values = [], ?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder whereLikeSmart(string|callable $column, string $value = '', ?string $locale = null)
 * @method \Illuminate\Database\Eloquent\Builder orWhereLikeSmart(string|callable $column, string $value = '', ?string $locale = null)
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

    // =========================================================
    //  HELPERS INTERNES
    // =========================================================

    /**
     * Construit un closure whereExists ciblant uniquement la traduction
     * "gagnante" (meilleure locale disponible selon l'ordre de repli).
     *
     * SQL produit :
     *   EXISTS (
     *     SELECT * FROM translations
     *     WHERE translations.foreign_key = parent.key
     *       AND translations.locale IN ('en', 'fr', ...)
     *       AND translations.locale = (              ← meilleure locale seulement
     *             SELECT t_best.locale FROM translations AS t_best
     *             WHERE t_best.foreign_key = parent.key
     *               AND t_best.locale IN ('en', 'fr', ...)
     *             ORDER BY CASE t_best.locale WHEN 'en' THEN 1 WHEN 'fr' THEN 2 ... END
     *             LIMIT 1
     *           )
     *       AND <condition métier>                   ← ce que l'appelant injecte
     *   )
     *
     * Grâce à la contrainte sur la locale gagnante, la condition n'est évaluée
     * QUE sur la traduction prioritaire — et non sur n'importe quelle locale
     * disponible (comportement de whereHas).
     *
     * Toutes les valeurs passent par des bindings et les identifiants par la
     * grammaire (préfixe de tables et quoting respectés).
     */
    protected function buildBestTranslationExists(
        Builder $query,
        array $locales,
        callable $conditionCallback
    ): \Closure {
        $translationTable = $this->translations()->getRelated()->getTable();
        $foreignKey       = $this->getTranslationForeignKey();
        $localeCol        = $this->getLocaleColumn();
        $parentKey        = $this->getQualifiedKeyName();

        [$caseExpr, $caseBindings] = $this->localePriorityCase($query, "t_best.{$localeCol}", $locales);

        return function ($exists) use (
            $translationTable,
            $foreignKey,
            $localeCol,
            $parentKey,
            $locales,
            $caseExpr,
            $caseBindings,
            $conditionCallback
        ) {
            $exists->from($translationTable)
                ->whereColumn("{$translationTable}.{$foreignKey}", $parentKey)
                ->whereIn("{$translationTable}.{$localeCol}", $locales);

            // Avec une seule locale, la contrainte de "meilleure locale" est inutile
            if (count($locales) > 1) {
                $exists->where("{$translationTable}.{$localeCol}", '=', function ($best) use (
                    $translationTable,
                    $foreignKey,
                    $localeCol,
                    $parentKey,
                    $locales,
                    $caseExpr,
                    $caseBindings
                ) {
                    $best->select("t_best.{$localeCol}")
                        ->from("{$translationTable} as t_best")
                        ->whereColumn("t_best.{$foreignKey}", $parentKey)
                        ->whereIn("t_best.{$localeCol}", $locales)
                        ->orderByRaw("{$caseExpr} ASC", $caseBindings)
                        ->limit(1);
                });
            }

            // Injection de la condition métier (where, whereNull, whereBetween…)
            $conditionCallback($exists);
        };
    }

    /**
     * Point d'entrée unique pour whereExists / orWhereExists /
     * whereNotExists / orWhereNotExists sur la traduction gagnante.
     *
     * Cas callable : on passe par whereHas car le callable attend un Eloquent builder,
     * et whereExists ne fournit qu'un Query\Builder bas niveau — les scopes Eloquent
     * ne seraient pas disponibles. Le fallback de locale ne s'applique pas aux callables
     * (le callable est responsable de ses propres conditions).
     *
     * Cas colonne string : on passe par whereExists avec la sous-requête de fallback,
     * qui garantit que la condition est évaluée UNIQUEMENT sur la locale gagnante.
     */
    protected function applyWhereT(
        Builder $query,
        array $locales,
        callable $conditionCallback,
        bool $or = false,
        bool $not = false,
        bool $isCallable = false
    ): Builder {
        // ── CAS CALLABLE : whereHas pour avoir le bon contexte Eloquent ──
        if ($isCallable) {
            $relation = $this->getTranslationsRelationName();
            $localeCol = $this->getLocaleColumn();

            $wrapper = function ($q) use ($conditionCallback, $locales, $localeCol) {
                $conditionCallback($q);
                $q->whereIn($localeCol, $locales);
            };

            return match (true) {
                $not && $or => $query->orWhereDoesntHave($relation, $wrapper),
                $not        => $query->whereDoesntHave($relation, $wrapper),
                $or         => $query->orWhereHas($relation, $wrapper),
                default     => $query->whereHas($relation, $wrapper),
            };
        }

        // ── CAS COLONNE : whereExists avec contrainte sur la locale gagnante ──
        $closure = $this->buildBestTranslationExists($query, $locales, $conditionCallback);

        return match (true) {
            $not && $or => $query->orWhereNotExists($closure),
            $not        => $query->whereNotExists($closure),
            $or         => $query->orWhereExists($closure),
            default     => $query->whereExists($closure),
        };
    }

    // =========================================================
    //  WHERE T
    // =========================================================

    public function scopeWhereT(Builder $query, string|callable $column, $operator = null, $value = null, $locale = null): Builder
    {
        $locales = $this->getLocalesForScope($locale, $query);

        if ($this->isScopeCallback($column)) {
            return $this->applyWhereT($query, $locales, $column, isCallable: true);
        }

        [$value, $operator] = $this->normalizeTArgs($operator, $value);
        return $this->applyWhereT($query, $locales, fn ($q) => $q->where($column, $operator, $value));
    }

    public function scopeOrWhereT(Builder $query, string|callable $column, $operator = null, $value = null, $locale = null): Builder
    {
        $locales = $this->getLocalesForScope($locale, $query);

        if ($this->isScopeCallback($column)) {
            return $this->applyWhereT($query, $locales, $column, or: true, isCallable: true);
        }

        [$value, $operator] = $this->normalizeTArgs($operator, $value);
        return $this->applyWhereT($query, $locales, fn ($q) => $q->where($column, $operator, $value), or: true);
    }

    public function scopeWhereNotT(Builder $query, string|callable $column, $operator = null, $value = null, $locale = null): Builder
    {
        $locales = $this->getLocalesForScope($locale, $query);

        if ($this->isScopeCallback($column)) {
            return $this->applyWhereT($query, $locales, $column, not: true, isCallable: true);
        }

        [$value, $operator] = $this->normalizeTArgs($operator, $value);
        return $this->applyWhereT($query, $locales, fn ($q) => $q->where($column, $operator, $value), not: true);
    }

    public function scopeOrWhereNotT(Builder $query, string|callable $column, $operator = null, $value = null, $locale = null): Builder
    {
        $locales = $this->getLocalesForScope($locale, $query);

        if ($this->isScopeCallback($column)) {
            return $this->applyWhereT($query, $locales, $column, or: true, not: true, isCallable: true);
        }

        [$value, $operator] = $this->normalizeTArgs($operator, $value);
        return $this->applyWhereT($query, $locales, fn ($q) => $q->where($column, $operator, $value), or: true, not: true);
    }

    // =========================================================
    //  WHERE NULL / NOT NULL
    // =========================================================

    public function scopeWhereNullT(Builder $query, string|callable $column, $locale = null): Builder
    {
        $locales = $this->getLocalesForScope($locale, $query);

        if ($this->isScopeCallback($column)) {
            return $this->applyWhereT($query, $locales, $column, isCallable: true);
        }

        return $this->applyWhereT($query, $locales, fn ($q) => $q->whereNull($column));
    }

    public function scopeWhereNotNullT(Builder $query, string|callable $column, $locale = null): Builder
    {
        $locales = $this->getLocalesForScope($locale, $query);

        if ($this->isScopeCallback($column)) {
            return $this->applyWhereT($query, $locales, $column, isCallable: true);
        }

        return $this->applyWhereT($query, $locales, fn ($q) => $q->whereNotNull($column));
    }

    public function scopeOrWhereNullT(Builder $query, string|callable $column, $locale = null): Builder
    {
        $locales = $this->getLocalesForScope($locale, $query);

        if ($this->isScopeCallback($column)) {
            return $this->applyWhereT($query, $locales, $column, or: true, isCallable: true);
        }

        return $this->applyWhereT($query, $locales, fn ($q) => $q->whereNull($column), or: true);
    }

    public function scopeOrWhereNotNullT(Builder $query, string|callable $column, $locale = null): Builder
    {
        $locales = $this->getLocalesForScope($locale, $query);

        if ($this->isScopeCallback($column)) {
            return $this->applyWhereT($query, $locales, $column, or: true, isCallable: true);
        }

        return $this->applyWhereT($query, $locales, fn ($q) => $q->whereNotNull($column), or: true);
    }

    // =========================================================
    //  WHERE BETWEEN / NOT BETWEEN
    // =========================================================

    public function scopeWhereBetweenT(Builder $query, string|callable $column, array $values = [], ?string $locale = null): Builder
    {
        $locales = $this->getLocalesForScope($locale, $query);

        if ($this->isScopeCallback($column)) {
            return $this->applyWhereT($query, $locales, $column, isCallable: true);
        }

        return $this->applyWhereT($query, $locales, fn ($q) => $q->whereBetween($column, $values));
    }

    public function scopeWhereNotBetweenT(Builder $query, string|callable $column, array $values = [], ?string $locale = null): Builder
    {
        $locales = $this->getLocalesForScope($locale, $query);

        if ($this->isScopeCallback($column)) {
            return $this->applyWhereT($query, $locales, $column, isCallable: true);
        }

        return $this->applyWhereT($query, $locales, fn ($q) => $q->whereNotBetween($column, $values));
    }

    public function scopeOrWhereBetweenT(Builder $query, string|callable $column, array $values = [], ?string $locale = null): Builder
    {
        $locales = $this->getLocalesForScope($locale, $query);

        if ($this->isScopeCallback($column)) {
            return $this->applyWhereT($query, $locales, $column, or: true, isCallable: true);
        }

        return $this->applyWhereT($query, $locales, fn ($q) => $q->whereBetween($column, $values), or: true);
    }

    public function scopeOrWhereNotBetweenT(Builder $query, string|callable $column, array $values = [], ?string $locale = null): Builder
    {
        $locales = $this->getLocalesForScope($locale, $query);

        if ($this->isScopeCallback($column)) {
            return $this->applyWhereT($query, $locales, $column, or: true, isCallable: true);
        }

        return $this->applyWhereT($query, $locales, fn ($q) => $q->whereNotBetween($column, $values), or: true);
    }

    // =========================================================
    //  WHERE IN / NOT IN
    // =========================================================

    public function scopeWhereInT(Builder $query, string|callable $column, array $values = [], ?string $locale = null): Builder
    {
        $locales = $this->getLocalesForScope($locale, $query);

        if ($this->isScopeCallback($column)) {
            return $this->applyWhereT($query, $locales, $column, isCallable: true);
        }

        return $this->applyWhereT($query, $locales, fn ($q) => $q->whereIn($column, $values));
    }

    public function scopeWhereNotInT(Builder $query, string|callable $column, array $values = [], ?string $locale = null): Builder
    {
        $locales = $this->getLocalesForScope($locale, $query);

        if ($this->isScopeCallback($column)) {
            return $this->applyWhereT($query, $locales, $column, isCallable: true);
        }

        return $this->applyWhereT($query, $locales, fn ($q) => $q->whereNotIn($column, $values));
    }

    public function scopeOrWhereInT(Builder $query, string|callable $column, array $values = [], ?string $locale = null): Builder
    {
        $locales = $this->getLocalesForScope($locale, $query);

        if ($this->isScopeCallback($column)) {
            return $this->applyWhereT($query, $locales, $column, or: true, isCallable: true);
        }

        return $this->applyWhereT($query, $locales, fn ($q) => $q->whereIn($column, $values), or: true);
    }

    public function scopeOrWhereNotInT(Builder $query, string|callable $column, array $values = [], ?string $locale = null): Builder
    {
        $locales = $this->getLocalesForScope($locale, $query);

        if ($this->isScopeCallback($column)) {
            return $this->applyWhereT($query, $locales, $column, or: true, isCallable: true);
        }

        return $this->applyWhereT($query, $locales, fn ($q) => $q->whereNotIn($column, $values), or: true);
    }

    // =========================================================
    //  WHERE LIKE
    // =========================================================

    public function scopeWhereLikeT(Builder $query, string|callable $column, string $value = '', ?string $locale = null): Builder
    {
        $locales = $this->getLocalesForScope($locale, $query);

        if ($this->isScopeCallback($column)) {
            return $this->applyWhereT($query, $locales, $column, isCallable: true);
        }

        return $this->applyWhereT($query, $locales, fn ($q) => $q->where($column, 'LIKE', $value));
    }

    public function scopeOrWhereLikeT(Builder $query, string|callable $column, string $value = '', ?string $locale = null): Builder
    {
        $locales = $this->getLocalesForScope($locale, $query);

        if ($this->isScopeCallback($column)) {
            return $this->applyWhereT($query, $locales, $column, or: true, isCallable: true);
        }

        return $this->applyWhereT($query, $locales, fn ($q) => $q->where($column, 'LIKE', $value), or: true);
    }

    // =========================================================
    //  ORDER BY / LATEST / OLDEST
    // =========================================================

    public function scopeLatestT(Builder $query, string $column = 'created_at', ?string $locale = null): Builder
    {
        return $this->scopeOrderByT($query, $column, 'desc', $locale);
    }

    public function scopeOldestT(Builder $query, string $column = 'created_at', ?string $locale = null): Builder
    {
        return $this->scopeOrderByT($query, $column, 'asc', $locale);
    }

    /**
     * Tri par colonne traduite avec support des replis.
     * Utilise une sous-requête LIMIT 1 ordonnée par priorité de locale.
     * La direction est validée par Eloquent (asc / desc).
     */
    public function scopeOrderByT(Builder $query, string $column, string $direction = 'asc', ?string $locale = null): Builder
    {
        $locales = $this->getLocalesForScope($locale, $query);

        return $query->orderBy($this->translatedValueSubquery($query, $column, $locales), $direction);
    }

    // =========================================================
    //  GROUP BY
    // =========================================================

    /**
     * GroupBy sur colonne traduite : la valeur traduite est sélectionnée
     * via une sous-requête (alias = nom de la colonne) puis groupée.
     */
    public function scopeGroupByT(Builder $query, string $column, ?string $locale = null): Builder
    {
        $locales = $this->getLocalesForScope($locale, $query);

        return $this->groupByTranslatedValue($query, $column, $locales);
    }

    /**
     * @param list<string> $locales
     */
    protected function groupByTranslatedValue(Builder $query, string $column, array $locales): Builder
    {
        if ($query->getQuery()->columns === null) {
            $query->select($this->getTable() . '.*');
        }

        return $query->selectSub($this->translatedValueSubquery($query, $column, $locales), $column)
            ->groupBy($column);
    }

    // =========================================================
    //  SMART SCOPES — WHERE
    // =========================================================

    /**
     * Quand $column est un callable, on délègue toujours vers whereT :
     * un callable opère forcément sur des colonnes de traduction.
     * Quand $column est une string, on détecte automatiquement via isTranslatableAttribute.
     */
    public function scopeWhereSmart(Builder $query, string|callable $column, $operator = null, $value = null, ?string $locale = null): Builder
    {
        if ($this->isScopeCallback($column) || $this->isTranslatableAttribute($column)) {
            return $this->scopeWhereT($query, $column, $operator, $value, $locale);
        }

        return $query->where($column, $operator, $value);
    }

    public function scopeWhereNotSmart(Builder $query, string|callable $column, $operator = null, $value = null, ?string $locale = null): Builder
    {
        if ($this->isScopeCallback($column) || $this->isTranslatableAttribute($column)) {
            return $this->scopeWhereNotT($query, $column, $operator, $value, $locale);
        }

        [$value, $operator] = $this->normalizeTArgs($operator, $value);
        return $query->whereNot($column, $operator, $value);
    }

    public function scopeOrWhereSmart(Builder $query, string|callable $column, $operator = null, $value = null, ?string $locale = null): Builder
    {
        if ($this->isScopeCallback($column) || $this->isTranslatableAttribute($column)) {
            return $this->scopeOrWhereT($query, $column, $operator, $value, $locale);
        }

        return $query->orWhere($column, $operator, $value);
    }

    // =========================================================
    //  SMART SCOPES — WHERE NULL / NOT NULL
    // =========================================================

    public function scopeWhereNullSmart(Builder $query, string|callable $column, ?string $locale = null): Builder
    {
        if ($this->isScopeCallback($column) || $this->isTranslatableAttribute($column)) {
            return $this->scopeWhereNullT($query, $column, $locale);
        }

        return $query->whereNull($column);
    }

    public function scopeWhereNotNullSmart(Builder $query, string|callable $column, ?string $locale = null): Builder
    {
        if ($this->isScopeCallback($column) || $this->isTranslatableAttribute($column)) {
            return $this->scopeWhereNotNullT($query, $column, $locale);
        }

        return $query->whereNotNull($column);
    }

    public function scopeOrWhereNullSmart(Builder $query, string|callable $column, ?string $locale = null): Builder
    {
        if ($this->isScopeCallback($column) || $this->isTranslatableAttribute($column)) {
            return $this->scopeOrWhereNullT($query, $column, $locale);
        }

        return $query->orWhereNull($column);
    }

    public function scopeOrWhereNotNullSmart(Builder $query, string|callable $column, ?string $locale = null): Builder
    {
        if ($this->isScopeCallback($column) || $this->isTranslatableAttribute($column)) {
            return $this->scopeOrWhereNotNullT($query, $column, $locale);
        }

        return $query->orWhereNotNull($column);
    }

    // =========================================================
    //  SMART SCOPES — WHERE BETWEEN / NOT BETWEEN
    // =========================================================

    public function scopeWhereBetweenSmart(Builder $query, Expression|string|callable $column, array $values = [], ?string $locale = null): Builder
    {
        if ($this->isScopeCallback($column) || (is_string($column) && $this->isTranslatableAttribute($column))) {
            return $this->scopeWhereBetweenT($query, $column, $values, $locale);
        }

        return $query->whereBetween($column, $values);
    }

    public function scopeWhereNotBetweenSmart(Builder $query, string|Expression|callable $column, array $values = [], ?string $locale = null): Builder
    {
        if ($this->isScopeCallback($column) || (is_string($column) && $this->isTranslatableAttribute($column))) {
            return $this->scopeWhereNotBetweenT($query, $column, $values, $locale);
        }

        return $query->whereNotBetween($column, $values);
    }

    public function scopeOrWhereBetweenSmart(Builder $query, string|Expression|callable $column, array $values = [], ?string $locale = null): Builder
    {
        if ($this->isScopeCallback($column) || (is_string($column) && $this->isTranslatableAttribute($column))) {
            return $this->scopeOrWhereBetweenT($query, $column, $values, $locale);
        }

        return $query->orWhereBetween($column, $values);
    }

    public function scopeOrWhereNotBetweenSmart(Builder $query, string|Expression|callable $column, array $values = [], ?string $locale = null): Builder
    {
        if ($this->isScopeCallback($column) || (is_string($column) && $this->isTranslatableAttribute($column))) {
            return $this->scopeOrWhereNotBetweenT($query, $column, $values, $locale);
        }

        return $query->orWhereNotBetween($column, $values);
    }

    // =========================================================
    //  SMART SCOPES — WHERE IN / NOT IN
    // =========================================================

    public function scopeWhereInSmart(Builder $query, string|Expression|callable $column, array $values = [], ?string $locale = null): Builder
    {
        if ($this->isScopeCallback($column) || (is_string($column) && $this->isTranslatableAttribute($column))) {
            return $this->scopeWhereInT($query, $column, $values, $locale);
        }

        return $query->whereIn($column, $values);
    }

    public function scopeWhereNotInSmart(Builder $query, string|Expression|callable $column, array $values = [], ?string $locale = null): Builder
    {
        if ($this->isScopeCallback($column) || (is_string($column) && $this->isTranslatableAttribute($column))) {
            return $this->scopeWhereNotInT($query, $column, $values, $locale);
        }

        return $query->whereNotIn($column, $values);
    }

    public function scopeOrWhereInSmart(Builder $query, string|Expression|callable $column, array $values = [], ?string $locale = null): Builder
    {
        if ($this->isScopeCallback($column) || (is_string($column) && $this->isTranslatableAttribute($column))) {
            return $this->scopeOrWhereInT($query, $column, $values, $locale);
        }

        return $query->orWhereIn($column, $values);
    }

    public function scopeOrWhereNotInSmart(Builder $query, string|Expression|callable $column, array $values = [], ?string $locale = null): Builder
    {
        if ($this->isScopeCallback($column) || (is_string($column) && $this->isTranslatableAttribute($column))) {
            return $this->scopeOrWhereNotInT($query, $column, $values, $locale);
        }

        return $query->orWhereNotIn($column, $values);
    }

    // =========================================================
    //  SMART SCOPES — WHERE LIKE
    // =========================================================

    public function scopeWhereLikeSmart(Builder $query, string|callable $column, string $value = '', ?string $locale = null): Builder
    {
        if ($this->isScopeCallback($column) || $this->isTranslatableAttribute($column)) {
            return $this->scopeWhereLikeT($query, $column, $value, $locale);
        }

        return $query->where($column, 'LIKE', $value);
    }

    public function scopeOrWhereLikeSmart(Builder $query, string|callable $column, string $value = '', ?string $locale = null): Builder
    {
        if ($this->isScopeCallback($column) || $this->isTranslatableAttribute($column)) {
            return $this->scopeOrWhereLikeT($query, $column, $value, $locale);
        }

        return $query->orWhere($column, 'LIKE', $value);
    }

    // =========================================================
    //  SMART SCOPES — ORDER BY / LATEST / OLDEST / GROUP BY
    // =========================================================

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
}
