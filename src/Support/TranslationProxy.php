<?php

namespace DbTranslatable\Support;

use Illuminate\Database\Eloquent\Model;

/**
 * Proxy permettant d'accéder à une traduction spécifique
 * sans modifier la locale globale ni celle du modèle.
 *
 * @internal
 */
class TranslationProxy
{
    /**
     * @param  Model&\DbTranslatable\Concerns\HasTranslations  $model
     */
    public function __construct(
        protected Model $model,
        protected string $locale
    ) {}

    /**
     * Locale ciblée par ce proxy.
     */
    public function locale(): string
    {
        return $this->locale;
    }

    /**
     * Récupère l'instance réelle du modèle de traduction (créée si absente).
     */
    public function model(): Model
    {
        return $this->model->getTranslationOrNew($this->locale);
    }

    /**
     * Indique si une traduction existe pour cette locale.
     */
    public function exists(): bool
    {
        return $this->model->hasLocale($this->locale);
    }

    public function __get(string $key): mixed
    {
        $useFallback = app(LocaleResolver::class)->useFallback(TranslationReadMode::EXPLICIT);

        return $this->model->getTranslatedAttributeForLocale($key, $this->locale, $useFallback);
    }

    public function __set(string $key, mixed $value): void
    {
        $this->model->setTranslatedAttributeForLocale($key, $value, $this->locale);
    }

    public function __isset(string $key): bool
    {
        return $this->__get($key) !== null;
    }

    /**
     * Redirige les appels de méthodes (save, update, delete, touch...)
     * vers l'instance de traduction réelle.
     */
    public function __call(string $method, array $arguments): mixed
    {
        $translation = $this->model();

        $result = $translation->{$method}(...$arguments);

        // API fluide : on renvoie le proxy pour permettre le chaînage
        return $result === $translation ? $this : $result;
    }
}
