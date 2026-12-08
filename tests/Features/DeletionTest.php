<?php

use DbTranslatable\Tests\Fixtures\Models\Post;
use DbTranslatable\Tests\Fixtures\Models\PostTranslation;

beforeEach(function () {
    // On s'assure d'avoir des données fraîches
    db_translatable()->setCurrentLocale('fr');
});

it('conserve les traductions lors d’un soft delete du parent', function () {
    $post = Post::create(['slug' => 'test-soft-delete']);
    $post->title = 'Titre FR';
    $post->save();

    $post->delete(); // Soft delete (Post utilise le trait SoftDeletes)

    // Le post est masqué mais existe toujours
    expect(Post::count())->toBe(0);
    // La traduction doit être intacte en base
    expect(PostTranslation::where('post_id', $post->id)->exists())->toBeTrue();
});

it('supprime définitivement les traductions lors d’un force delete du parent', function () {
    $post = Post::create(['slug' => 'test-force-delete']);
    $post->title = 'Titre FR';
    $post->save();

    $postId = $post->id;
    $post->forceDelete();

    // Vérification : Tout doit avoir disparu
    expect(Post::withTrashed()->find($postId))->toBeNull();
    expect(PostTranslation::where('post_id', $postId)->exists())->toBeFalse();
});

it('peut supprimer une seule langue via deleteTranslation avec un string', function () {
    $post = Post::create(['slug' => 'single-lang-delete']);

    // Création de deux langues
    db_translatable()->setCurrentLocale('fr');
    $post->title = 'Bonjour';
    db_translatable()->setCurrentLocale('en');
    $post->title = 'Hello';
    $post->save();

    // Suppression du français uniquement
    $post->deleteTranslation('fr');

    expect(PostTranslation::where('post_id', $post->id)->count())->toBe(1);
    expect(PostTranslation::where('post_id', $post->id)->where('locale', 'fr')->exists())->toBeFalse();
    expect(PostTranslation::where('post_id', $post->id)->where('locale', 'en')->exists())->toBeTrue();
});

it('peut supprimer plusieurs langues via deleteTranslations avec un array', function () {
    $post = Post::create(['slug' => 'multi-lang-delete']);

    $post->translations()->createMany([
        ['locale' => 'fr', 'title' => 'FR'],
        ['locale' => 'en', 'title' => 'EN'],
        ['locale' => 'es', 'title' => 'ES'],
    ]);

    $post->deleteTranslations(['fr', 'en']);

    expect(PostTranslation::where('post_id', $post->id)->count())->toBe(1);
    expect(PostTranslation::where('post_id', $post->id)->first()->locale)->toBe('es');
});

it('peut supprimer toutes les langues sauf certaines via deleteTranslationsExcept', function () {
    $post = Post::create(['slug' => 'except-lang-delete']);

    $post->translations()->createMany([
        ['locale' => 'fr', 'title' => 'FR'],
        ['locale' => 'en', 'title' => 'EN'],
        ['locale' => 'de', 'title' => 'DE'],
    ]);

    // On garde uniquement l'allemand
    $post->deleteTranslationsExcept('de');

    expect(PostTranslation::where('post_id', $post->id)->count())->toBe(1);
    expect(PostTranslation::where('post_id', $post->id)->first()->locale)->toBe('de');
});

it('vide le cache après la suppression d’une langue', function () {
    config()->set('db-translatable.cache.enabled', true);

    $post = Post::create(['slug' => 'cache-delete-test']);
    $post->title = 'Cached Title';
    $post->save();

    // On accède pour mettre en cache
    $oldTitle = $post->title;

    // Suppression de la traduction
    $post->deleteTranslation('fr');

    // On retire la relation de la mémoire pour forcer le check cache/DB
    $post->unsetRelation('translations');

    expect($post->title)->toBeNull();
});
