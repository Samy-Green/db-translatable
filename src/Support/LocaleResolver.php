<?php

namespace DbTranslatable\Support;

use DbTranslatable\Exceptions\LocaleNotAllowedException;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Session;
use RuntimeException;

/**
 * Résolution de la locale courante et des règles de repli.
 *
 * Toute la configuration est lue à la volée (`config()`),
 * ce qui permet de la modifier à l'exécution (tests, middleware...).
 */
class LocaleResolver
{
    /**
     * Retourne la locale courante en fonction du driver configuré.
     *
     * Une locale fournie par le client (session, cookie) mais non autorisée
     * par la configuration est ignorée au profit de la locale par défaut.
     */
    public function current(): string
    {
        $locale = $this->readFromDriver();

        if ($locale !== null && ! $this->isAllowed($locale)) {
            $locale = null;
        }

        // Si le driver n'a rien renvoyé, on prend la valeur par défaut
        $locale = $locale ?: config('db-translatable.locale.default');

        if (empty($locale)) {
            throw new RuntimeException("La locale courante n'a pas pu être résolue !");
        }

        return (string) $locale;
    }

    /**
     * Définit la locale courante selon le driver actif, après validation.
     *
     * @throws LocaleNotAllowedException
     */
    public function setCurrentLocale(string $locale): void
    {
        $this->assertLocaleIsAllowed($locale);

        switch ($this->driver()) {
            case 'session':
                Session::put($this->driverKey('session'), $locale);
                break;

            case 'cookie':
                Cookie::queue(
                    $this->driverKey('cookie'),
                    $locale,
                    (int) config('db-translatable.locale.drivers.cookie.minutes', 525600)
                );
                break;

            case 'static':
            default:
                config(['db-translatable.locale.drivers.static.value' => $locale]);
                break;
        }

        // Synchronisation immédiate avec l'application Laravel
        app()->setLocale($locale);
    }

    /**
     * Indique si une locale est autorisée par la configuration.
     */
    public function isAllowed(string $locale): bool
    {
        $allowed = config('db-translatable.locale.allowed');

        // Liste vide ou nulle : tout est autorisé
        if (empty($allowed)) {
            return true;
        }

        if (in_array($locale, (array) $allowed, true)) {
            return true;
        }

        return (bool) config('db-translatable.locale.allow_unknown', false);
    }

    /**
     * Vérifie si la locale fournie est autorisée selon la configuration.
     *
     * @throws LocaleNotAllowedException
     */
    public function assertLocaleIsAllowed(string $locale): void
    {
        if (! $this->isAllowed($locale)) {
            throw LocaleNotAllowedException::make($locale);
        }
    }

    /**
     * Résout la liste ordonnée des locales de repli pour une locale donnée
     * (repli spécifique d'abord, puis repli global), sans doublon
     * et sans la locale elle-même.
     *
     * @return list<string>
     */
    public function fallbacksFor(string $currentLocale): array
    {
        $fallbacks = array_merge(
            (array) config("db-translatable.locale.map_fallbacks.{$currentLocale}", []),
            (array) config('db-translatable.locale.fallback', [])
        );

        return array_values(array_unique(array_filter(
            $fallbacks,
            fn ($locale) => is_string($locale) && $locale !== '' && $locale !== $currentLocale
        )));
    }

    /**
     * Retourne la locale de repli globale principale, ou null si aucune.
     */
    public function fallback(): ?string
    {
        $global = array_values(array_filter(
            (array) config('db-translatable.locale.fallback', []),
            fn ($locale) => is_string($locale) && $locale !== ''
        ));

        return $global[0] ?? null;
    }

    /**
     * Indique si le mécanisme de repli est activé pour un mode de lecture.
     *
     * Le repli peut être configuré de deux façons :
     *  - bool global : true / false
     *  - tableau par mode : ['auto' => true, 'forced' => false, 'explicit' => false]
     */
    public function useFallback(TranslationReadMode $mode = TranslationReadMode::AUTO): bool
    {
        $useFallback = config('db-translatable.locale.use_fallback');

        if (is_array($useFallback)) {
            return (bool) ($useFallback[$mode->value] ?? false);
        }

        return (bool) $useFallback;
    }

    /**
     * Indique si le mode strict est activé.
     */
    public function strict(): bool
    {
        return (bool) config('db-translatable.locale.strict');
    }

    /**
     * Résout la locale finale à utiliser selon l'existence d'une traduction
     * (locale courante, sinon repli global principal).
     *
     * @throws RuntimeException en mode strict si aucune locale n'est utilisable
     */
    public function resolve(bool $translationExists): ?string
    {
        $current = $this->current();

        if ($translationExists) {
            return $current;
        }

        if ($this->useFallback() && ($fallback = $this->fallback()) !== null) {
            return $fallback;
        }

        if ($this->strict()) {
            throw new RuntimeException("Aucune traduction disponible pour la locale [{$current}].");
        }

        return null;
    }

    /**
     * Valeur retournée quand une traduction est absente.
     */
    public function getMissingValue(): mixed
    {
        return config('db-translatable.locale.missing_value');
    }

    /**
     * Modifie la valeur retournée quand une traduction est absente.
     */
    public function setMissingValue(mixed $value): void
    {
        config(['db-translatable.locale.missing_value' => $value]);
    }

    /**
     * Lit la locale brute depuis le driver configuré.
     */
    protected function readFromDriver(): ?string
    {
        $locale = match ($this->driver()) {
            'session' => Session::get($this->driverKey('session')),
            'cookie' => $this->readCookie(),
            default => config('db-translatable.locale.drivers.static.value'),
        };

        return is_string($locale) && $locale !== '' ? $locale : null;
    }

    /**
     * Lit la locale depuis les cookies : d'abord ceux mis en file d'attente
     * pendant la requête courante, puis ceux envoyés par le navigateur.
     */
    protected function readCookie(): mixed
    {
        $key = $this->driverKey('cookie');

        return Cookie::queued($key)?->getValue() ?: Cookie::get($key);
    }

    protected function driver(): string
    {
        return (string) config('db-translatable.locale.driver', 'static');
    }

    protected function driverKey(string $driver): string
    {
        $defaults = ['session' => 'translatable.locale', 'cookie' => 'translatable_locale'];

        return (string) config("db-translatable.locale.drivers.{$driver}.key", $defaults[$driver] ?? $driver);
    }
}
