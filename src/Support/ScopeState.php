<?php

namespace DbTranslatable\Support;

use Illuminate\Database\Eloquent\Builder;
use WeakMap;

/**
 * Options de traduction propres à une requête (forLocale, withFallbacks,
 * withoutFallbacks).
 *
 * L'état est rattaché au Builder via une WeakMap plutôt que par des
 * propriétés dynamiques (dépréciées depuis PHP 8.2) : il disparaît
 * automatiquement avec la requête.
 *
 * @internal
 */
final class ScopeState
{
    /** @var WeakMap<Builder, array<string, mixed>>|null */
    private static ?WeakMap $states = null;

    public static function get(Builder $query, string $key, mixed $default = null): mixed
    {
        return self::map()[$query][$key] ?? $default;
    }

    public static function has(Builder $query, string $key): bool
    {
        return isset(self::map()[$query]) && array_key_exists($key, self::map()[$query]);
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public static function set(Builder $query, array $values): void
    {
        $map = self::map();
        $map[$query] = array_merge($map[$query] ?? [], $values);
    }

    /**
     * @return array<string, mixed>
     */
    public static function all(Builder $query): array
    {
        return self::map()[$query] ?? [];
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public static function replace(Builder $query, array $values): void
    {
        $map = self::map();
        $map[$query] = $values;
    }

    /**
     * Recopie l'état d'une requête vers une autre (sous-requête imbriquée).
     */
    public static function inherit(Builder $from, Builder $to): void
    {
        if ($from !== $to && isset(self::map()[$from])) {
            self::set($to, self::map()[$from]);
        }
    }

    private static function map(): WeakMap
    {
        return self::$states ??= new WeakMap;
    }
}
