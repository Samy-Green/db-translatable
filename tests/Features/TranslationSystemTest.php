<?php

use DbTranslatable\Support\LocaleResolver;
use DbTranslatable\Tests\Fixtures\Models\Post;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

it('utilise le cache pour éviter les requêtes redondantes', function () {
    config()->set('db-translatable.cache.enabled', true);
    config()->set('db-translatable.cache.store', 'array');

    $resolver = new LocaleResolver;
    $resolver->setCurrentLocale('en');
    $post = Post::create(['slug' => 'cache-test']);
    $post->title = 'Version EN';
    $post->save();

    // On vide la relation chargée en mémoire pour forcer l'usage du cache/DB
    $post->unsetRelation('translations');

    DB::enableQueryLog();

    // Premier accès : met en cache
    $title1 = $post->title;
    // Deuxième accès : doit utiliser le cache
    $title2 = $post->title;

    expect($title1)->toBe('Version EN');
    expect($title2)->toBe('Version EN');

    // Il ne devrait y avoir qu'une seule requête de sélection des traductions
    $queries = collect(DB::getQueryLog())->filter(fn ($q) => str_contains($q['query'], 'select'));
    expect($queries->count())->toBe(1);
});

it('invalide le cache lors de la modification du modèle', function () {
    config()->set('db-translatable.cache.enabled', true);
    $resolver = new LocaleResolver;
    $resolver->setCurrentLocale('fr');

    $post = Post::create(['slug' => 'cache-invalidation']);
    $post->title = 'Old Title';
    $post->save();

    // Premier accès pour mettre en cache
    $post->title;

    // Modification
    $post->title = 'New Title';
    $post->save(); // Doit appeler $model->translationCache()->forget($model)

    // On force un rechargement propre
    $post->unsetRelation('translations');

    expect($post->title)->toBe('New Title');
});

it('applique le fallback de locale si la traduction est manquante', function () {
    config()->set('db-translatable.locale.fallback', 'en');

    $post = Post::create(['slug' => 'fallback-test']);

    $resolver = new LocaleResolver;
    $resolver->setCurrentLocale('fr');
    $post->title = 'English Title';
    $post->save();

    // On passe en FR (où il n'y a pas de titre)
    $resolver->setCurrentLocale('fr');
    expect($post->title)->toBe('English Title');
});

it('lève une exception en mode strict si aucune traduction n’existe', function () {
    $resolver = new LocaleResolver;
    $resolver->setCurrentLocale('en');

    config()->set('db-translatable.locale.strict', true);
    config()->set('db-translatable.locale.fallback', value: null);

    $post = Post::create(['slug' => 'strict-test']);
    $resolver->setCurrentLocale('fr');

    expect(fn () => $post->title)->toThrow(\RuntimeException::class);
});
