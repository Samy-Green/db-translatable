<?php

use DbTranslatable\Tests\Fixtures\Models\Post;
use DbTranslatable\Tests\Fixtures\Models\PostTranslation;

it('ne supprime pas les traductions lors d’un soft delete', function () {
    // Créer le post et sa traduction
    $post = Post::create(['slug' => 'soft']);
    $post->title = 'Soft';
    $post->save();

    // Supprimer le post (soft delete)
    $post->delete();

    // Vérification
    expect(PostTranslation::count())->toBe(1);
});

it('supprime les traductions lors d’un force delete', function () {
    $post = Post::create(['slug' => 'force']);
    $post->title = 'Force';
    $post->save();

    $post->forceDelete();

    expect(PostTranslation::count())->toBe(0);
});
