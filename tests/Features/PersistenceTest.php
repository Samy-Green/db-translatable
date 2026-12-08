<?php

use DbTranslatable\Support\LocaleResolver;
use DbTranslatable\Tests\Fixtures\Models\Post;
use DbTranslatable\Tests\Fixtures\Models\PostTranslation;
use function PHPUnit\Framework\assertEquals;

it('crée un modèle et ses traductions via la méthode create', function () {
    db_translatable()->setCurrentLocale('fr');

    $post = Post::create([
        'slug'    => 'nouvel-article',
        'title'   => 'Titre en Français',
        'content' => 'Contenu du post',
    ]);

    // Vérification table principale via Eloquent pour éviter assertDatabaseHas
    $dbPost = Post::find($post->id);
    expect($dbPost->slug)->toBe('nouvel-article');

    // Vérification table de traduction
    $translation = PostTranslation::where([
        'post_id' => $post->id,
        'locale'  => 'fr'
    ])->first();

    expect($translation)->not->toBeNull()
        ->and($translation->title)->toBe('Titre en Français')
        ->and($translation->content)->toBe('Contenu du post');
});

it('met à jour les traductions via la méthode update sur une instance', function () {

    $resolver = new LocaleResolver;
    $resolver->setCurrentLocale('en');

    $post = Post::create([
        'slug'  => 'update-test',
        'title' => 'Old Title',
    ]);

    $post->update([
        'slug'  => 'updated-slug',
        'title' => 'New Title',
    ]);

    $post->refresh();

    expect($post->slug)->toBe('updated-slug');
    expect($post->title)->toBe('New Title');

    // Vérification directe en DB
    $exists = PostTranslation::where([
        'post_id' => $post->id,
        'locale'  => 'en',
        'title'   => 'New Title',
    ])->exists();

    expect($exists)->toBeTrue();
});

it('crée une nouvelle traduction lors de l’update si la locale change', function () {
    $resolver = new LocaleResolver;
    $resolver->setCurrentLocale('fr');
    $post = Post::create([
        'slug'  => 'multi-update',
        'title' => 'Bonjour',
    ]);

    $resolver = new LocaleResolver;
    $resolver->setCurrentLocale('en');
    $post->update([
        'title' => 'Hello',
    ]);

    expect(PostTranslation::count())->toBe(2);

    expect(PostTranslation::where('locale', 'fr')->first()->title)->toBe('Bonjour');
    expect(PostTranslation::where('locale', 'en')->first()->title)->toBe('Hello');
});

it('ne crée pas de ligne de traduction si aucun champ traduit n’est fourni', function () {
    $post = Post::create(['slug' => 'only-slug']);

    expect(PostTranslation::where('post_id', $post->id)->exists())->toBeFalse();
});
