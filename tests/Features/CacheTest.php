<?php

use DbTranslatable\Tests\Fixtures\Models\Post;
use Illuminate\Support\Facades\DB;

it('utilise le cache des traductions', function () {
    config()->set('db-translatable.cache.enabled', true);

    app()->setLocale('en');
    $post = Post::create(['slug' => 'cache']);
    $post->title = 'Cached';
    $post->save();

    DB::enableQueryLog();

    $post->title;
    $post->title;

    expect(count(DB::getQueryLog()))->toBeLessThan(3);
});
