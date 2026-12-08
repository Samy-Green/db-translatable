<?php

use DbTranslatable\Support\LocaleResolver;
use DbTranslatable\Tests\Fixtures\Models\Post;
use DbTranslatable\Tests\Fixtures\Models\PostTranslation;
use Illuminate\Support\Facades\DB;

/*
|--------------------------------------------------------------------------
| Tests de la Cascade de Fallbacks (Modèle)
|--------------------------------------------------------------------------
*/

it('utilise la cascade de fallbacks globaux (array)', function () {
    // Config: es -> (fr) -> (en)
    config(['db-translatable.locale.fallback' => ['fr', 'en']]);

    $post = Post::create(['slug' => 'test-cascade']);

    // On ne crée une traduction qu'en anglais
    $post->setTranslatedAttributeForLocale('title', 'English Title', 'en');
    $post->save();

    $resolver = app(LocaleResolver::class);
    $resolver->setCurrentLocale('es');

    // es est absent, fr est absent, il doit trouver en
    expect($post->title)->toBe('English Title');
});

it('priorise le mapping spécifique par langue avant le fallback global', function () {
    /**
     * Config :
     * - Global fallback: en
     * - es fallback: pt
     */
    config([
        'db-translatable.locale.fallback' => 'en',
        'db-translatable.locale.map_fallbacks' => [
            'es' => 'pt'
        ]
    ]);

    $post = Post::create(['slug' => 'test-map']);
    $post->setTranslatedAttributeForLocale('title', 'Titulo PT', 'pt');
    $post->setTranslatedAttributeForLocale('title', 'Title EN', 'en');
    $post->save();

    $resolver = app(LocaleResolver::class);
    $resolver->setCurrentLocale('es');

    // Doit trouver 'pt' car spécifique à 'es', même si 'en' existe
    expect($post->title)->toBe('Titulo PT');
});

it('retourne la valeur manquante si toute la cascade échoue', function () {
    config(['db-translatable.locale.fallback' => ['fr']]);

    $post = Post::create(['slug' => 'test-fail']);
    // Traduction uniquement en allemand
    $post->setTranslatedAttributeForLocale('title', 'Titel DE', 'de');
    $post->save();

    $resolver = app(LocaleResolver::class);
    $resolver->setCurrentLocale('it');

    // it -> fr -> null
    expect($post->title)->toBeNull(); // Ou la valeur configurée comme missing
});

/*
|--------------------------------------------------------------------------
| Tests des Scopes SQL avec Fallback
|--------------------------------------------------------------------------
*/

it('filtre les résultats en utilisant les fallbacks dans le scope whereT', function () {
    // Activer les fallbacks dans les scopes
    config([
        'db-translatable.eloquent.use_fallback_in_scopes' => true,
        'db-translatable.locale.fallback' => ['en']
    ]);

    // Post 1: Traduit en FR
    $p1 = Post::create(['slug' => 'post-fr']);
    $p1->setTranslatedAttributeForLocale('title', 'Bonjour', 'fr');
    $p1->save();

    // Post 2: Traduit en EN (le fallback)
    $p2 = Post::create(['slug' => 'post-en']);
    $p2->setTranslatedAttributeForLocale('title', 'Hello', 'en');
    $p2->save();

    $resolver = app(LocaleResolver::class);
    $resolver->setCurrentLocale('fr');

    // On cherche "Hello" alors qu'on est en locale "fr"
    // Grâce au fallback 'en', le post-en doit être trouvé.
    $results = Post::whereT('title', 'Hello')->get();

    expect($results->count())->toBe(1);
    expect($results->first()->slug)->toBe('post-en');
});

it('ne trouve rien dans le scope si le fallback est désactivé', function () {
    config([
        'db-translatable.eloquent.use_fallback_in_scopes' => false,
        'db-translatable.locale.fallback' => ['en']
    ]);

    $p2 = Post::create(['slug' => 'post-en']);
    $p2->setTranslatedAttributeForLocale('title', 'Hello', 'en');
    $p2->save();

    $resolver = app(LocaleResolver::class);
    $resolver->setCurrentLocale('fr');

    // En FR, sans fallback, "Hello" (qui est en EN) ne doit pas être trouvé
    expect(Post::whereT('title', 'Hello')->count())->toBe(0);
});

/*
|--------------------------------------------------------------------------
| Tests des méthodes utilitaires
|--------------------------------------------------------------------------
*/

it('récupère toutes les traductions disponibles sous forme de tableau', function () {
    $post = Post::create(['slug' => 'get-trads']);
    $post->setTranslatedAttributeForLocale('title', 'Titre', 'fr');
    $post->setTranslatedAttributeForLocale('title', 'Title', 'en');
    $post->save();

    $translations = $post->getTranslations('title');

    expect($translations)->toBeArray();
    expect($translations)->toHaveKey('fr', 'Titre');
    expect($translations)->toHaveKey('en', 'Title');
});

it('vérifie correctement l’existence d’une locale via hasLocale', function () {
    $post = Post::create(['slug' => 'has-locale']);
    $post->setTranslatedAttributeForLocale('title', 'Titre', 'fr');
    $post->save();

    expect($post->hasLocale('fr'))->toBeTrue();
    expect($post->hasLocale('de'))->toBeFalse();
});
