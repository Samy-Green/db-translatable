<?php

use DbTranslatable\Tests\Fixtures\Models\Post;

it('lit et écrit des attributs traduits', function () {
    app()->setLocale('fr');

    $post = Post::create(['slug' => 'hello']);
    $post->title = 'Bonjour';
    $post->content = 'Contenu FR';

    $post->save();

    expect($post->title)->toBe('Bonjour');
});
