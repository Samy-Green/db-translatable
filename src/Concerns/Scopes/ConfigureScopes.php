<?php

namespace DbTranslatable\Concerns\Scopes;

use DbTranslatable\Support\ScopeState;
use Illuminate\Database\Eloquent\Builder;

/**
 * Options de traduction propres à une requête et outils communs aux scopes.
 *
 * @method static \Illuminate\Database\Eloquent\Builder forLocale(?string $locale, ?callable $callback = null, bool $reset = false)
 * @method static \Illuminate\Database\Eloquent\Builder withoutFallbacks(?callable $callback = null, bool $reset = false)
 * @method static \Illuminate\Database\Eloquent\Builder withFallbacks(null|string|array $locales = null, ?callable $callback = null, bool $reset = false)
 *
 * @internal
 */
trait ConfigureScopes
{
    /**
     * Définit la locale de référence pour cette requête uniquement.
     */
    public function scopeForLocale(Builder $query, ?string $locale, ?callable $callback = null, bool $reset = false): Builder
    {
        if ($locale !== null) {
            $this->localeResolver()->assertLocaleIsAllowed($locale);
        }

        return $this->withScopeState($query, ['locale' => $locale], $callback, $reset);
    }

    /**
     * Désactive les replis pour cette requête uniquement.
     */
    public function scopeWithoutFallbacks(Builder $query, ?callable $callback = null, bool $reset = false): Builder
    {
        return $this->withScopeState($query, ['fallback' => false, 'fallback_locales' => null], $callback, $reset);
    }

    /**
     * Active les replis pour cette requête uniquement,
     * éventuellement avec une liste de locales de repli explicite.
     */
    public function scopeWithFallbacks(Builder $query, null|string|array $locales = null, ?callable $callback = null, bool $reset = false): Builder
    {
        return $this->withScopeState($query, [
            'fallback' => true,
            'fallback_locales' => $locales !== null ? array_values((array) $locales) : null,
        ], $callback, $reset);
    }

    /**
     * Applique un état à la requête ; avec $reset, l'état précédent est
     * restauré après l'exécution du callback.
     *
     * @param  array<string, mixed>  $state
     */
    protected function withScopeState(Builder $query, array $state, ?callable $callback, bool $reset): Builder
    {
        $previous = ScopeState::all($query);

        ScopeState::set($query, $state);

        if ($callback) {
            $callback($query);

            if ($reset) {
                ScopeState::replace($query, $previous);
            }
        }

        return $query;
    }

    /**
     * Locales à interroger, par ordre de priorité.
     *
     * Locale de base : paramètre explicite > forLocale() > locale courante.
     * Replis : withoutFallbacks() / withFallbacks() > `use_fallback_in_scopes`.
     *
     * @return list<string>
     */
    protected function getLocalesForScope(?string $locale, ?Builder $query = null): array
    {
        $current = $this->getScopeBaseLocale($locale, $query);

        $fallback = $query !== null && ScopeState::has($query, 'fallback')
            ? (bool) ScopeState::get($query, 'fallback')
            : (bool) config('db-translatable.eloquent.use_fallback_in_scopes', false);

        if (! $fallback) {
            return [$current];
        }

        $fallbacks = ($query !== null ? ScopeState::get($query, 'fallback_locales') : null)
            ?? $this->localeResolver()->fallbacksFor($current);

        return array_values(array_unique(array_merge([$current], $fallbacks)));
    }

    /**
     * Locale de base d'un scope (sans replis).
     */
    protected function getScopeBaseLocale(?string $locale, ?Builder $query = null): string
    {
        if ($locale !== null) {
            $this->localeResolver()->assertLocaleIsAllowed($locale);

            return $locale;
        }

        return ($query !== null ? ScopeState::get($query, 'locale') : null)
            ?? $this->localeResolver()->current();
    }

    /**
     * Un "callable" de colonne est une closure (ou un callable non textuel).
     * Une chaîne n'est JAMAIS considérée comme un callable : sans cela, une
     * colonne nommée `date`, `key`, `link`, `max`... était exécutée comme
     * fonction PHP au lieu d'être filtrée.
     */
    protected function isScopeCallback(mixed $column): bool
    {
        return ! is_string($column) && is_callable($column);
    }

    /**
     * Transmet les options de traduction d'une requête à une sous-requête
     * imbriquée (where(function ($q) { ... })).
     */
    protected function inheritScopeState(Builder $from, Builder $to): Builder
    {
        ScopeState::inherit($from, $to);

        return $to;
    }

    /**
     * Normalise ($operator, $value) à la façon d'Eloquent : si $value est
     * null et que $operator n'est pas un opérateur, $operator est la valeur.
     *
     * @return array{0: mixed, 1: string}
     */
    protected function normalizeTArgs(mixed $operator, mixed $value): array
    {
        if ($value === null && ! $this->isScopeOperator($operator)) {
            return [$operator, '='];
        }

        return [$value, $operator];
    }

    protected function isScopeOperator(mixed $operator): bool
    {
        return is_string($operator) && in_array(strtolower($operator), [
            '=', '<', '>', '<=', '>=', '<>', '!=', '<=>', 'like', 'like binary', 'not like', 'ilike',
            'not ilike', 'rlike', 'not rlike', 'regexp', 'not regexp', '&', '|', '^', '<<', '>>', '&~',
            '~', '~*', '!~', '!~*', 'similar to', 'not similar to',
        ], true);
    }

    /**
     * Expression SQL ordonnant les locales par priorité (CASE ... END) et ses bindings.
     *
     * @param  list<string>  $locales
     * @return array{0: string, 1: list<string>}
     */
    protected function localePriorityCase(Builder $query, string $qualifiedLocaleColumn, array $locales): array
    {
        $column = $query->getQuery()->getGrammar()->wrap($qualifiedLocaleColumn);

        $cases = '';
        foreach (array_values($locales) as $index => $locale) {
            $cases .= 'WHEN ? THEN '.($index + 1).' ';
        }

        return ["CASE {$column} {$cases}ELSE ".(count($locales) + 1).' END', array_values($locales)];
    }

    /**
     * Sous-requête renvoyant la valeur d'une colonne traduite pour la
     * meilleure locale disponible (ordre de priorité de $locales).
     *
     * @param  list<string>  $locales
     */
    protected function translatedValueSubquery(Builder $query, string $column, array $locales): \Closure
    {
        $translationTable = $this->translations()->getRelated()->getTable();
        $foreignKey = $this->getTranslationForeignKey();
        $localeColumn = $this->getLocaleColumn();
        $parentKey = $this->getQualifiedKeyName();

        [$case, $bindings] = $this->localePriorityCase($query, "{$translationTable}.{$localeColumn}", $locales);

        return function ($sub) use ($translationTable, $foreignKey, $localeColumn, $parentKey, $column, $locales, $case, $bindings) {
            $sub->select("{$translationTable}.{$column}")
                ->from($translationTable)
                ->whereColumn("{$translationTable}.{$foreignKey}", $parentKey)
                ->whereIn("{$translationTable}.{$localeColumn}", $locales);

            if (count($locales) > 1) {
                $sub->orderByRaw("{$case} ASC", $bindings);
            }

            $sub->limit(1);
        };
    }
}
