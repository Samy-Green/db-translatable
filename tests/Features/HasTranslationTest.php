<?php

use DbTranslatable\Support\LocaleResolver;
use DbTranslatable\Tests\Fixtures\Models\Post;
use DbTranslatable\Tests\Fixtures\Models\PostTranslation;
use Illuminate\Support\Facades\DB;

it('persiste automatiquement les traductions dans la bonne locale', function () {
    $resolver = new LocaleResolver;
    $resolver->setCurrentLocale('fr');
    $post = Post::create(['slug' => 'test-persistance']);
    $post->title = 'Bonjour'; // Déclenché par setAttribute
    $post->save();

    expect(PostTranslation::count())->toBe(1);
    expect(PostTranslation::where([
        'post_id' => $post->id,
        'locale'  => 'fr',
        'title'   => 'Bonjour'
    ])->exists())->toBeTrue();
});

it('gère plusieurs locales simultanément', function () {
    $resolver = new LocaleResolver;

    $post = Post::create(['slug' => 'multi-lang']);
    $resolver->setCurrentLocale('fr');
    $post->title = 'Chat';

    $resolver->setCurrentLocale('en');
    $post->title = 'Cat';

    $post->save();

    expect($post->translations()->count())->toBe(2);

    $resolver->setCurrentLocale('fr');
    expect($post->title)->toBe('Chat');

    $resolver->setCurrentLocale('en');
    expect($post->title)->toBe('Cat');
});

it('ne supprime pas les traductions lors d’un soft delete', function () {
    $post = Post::create(['slug' => 'soft-delete-test']);
    $post->title = 'Titre FR';
    $post->save();

    $post->delete(); // Soft Delete Eloquent

    expect(Post::count())->toBe(0); // Caché car soft deleted
    expect(PostTranslation::count())->toBe(1); // Toujours en base
});

it('supprime définitivement les traductions lors d’un force delete', function () {
    $post = Post::create(['slug' => 'force-delete-test']);
    $post->title = 'Titre FR';
    $post->save();

    $post->forceDelete();

    expect(PostTranslation::count())->toBe(0);
});

it('charge automatiquement les traductions si configuré', function () {
    config()->set('db-translatable.eloquent.autoload', true);

    $post = Post::create(['slug' => 'autoload']);
    $post->title = 'Autoload Me';
    $post->save();

    // On récupère une nouvelle instance
    $freshPost = Post::find($post->id);

    expect($freshPost->relationLoaded('translations'))->toBeTrue();
});
