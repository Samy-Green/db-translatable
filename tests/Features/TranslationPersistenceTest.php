<?php

use DbTranslatable\Support\LocaleResolver;
use DbTranslatable\Tests\Fixtures\Models\Post;
use DbTranslatable\Tests\Fixtures\Models\PostTranslation;

it('persiste automatiquement les traductions', function () {
    $resolver = new LocaleResolver;
    $resolver->setCurrentLocale('en');
    $post = Post::create(['slug' => 'test']);
    $post->title = 'Hello';
    $post->save();

    expect(PostTranslation::count())->toBe(1);

    $translation = PostTranslation::first();
    expect($translation->locale)->toBe(expected: 'en');
    expect($translation->title)->toBe('Hello');
});
