<?php

use DbTranslatable\Support\LocaleResolver;
use DbTranslatable\Support\TranslationProxy;
use DbTranslatable\Tests\Fixtures\Models\Post;
use DbTranslatable\Tests\Fixtures\Models\PostTranslation;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    DB::table('post_translations')->truncate();
    DB::table('posts')->truncate();
});

//---------------------------------------------------------------------
// useLocale / resetLocale
//---------------------------------------------------------------------
it('force temporairement une locale avec useLocale et resetLocale', function () {
    (new LocaleResolver)->setCurrentLocale("fr");
    config()->set('db-translatable.locale.use_fallback', null);

    $post = Post::create(['slug' => 'force-locale']);
    $post->title = 'Bonjour FR';
    expect($post->getLocaleToUse())->toBe('fr');
    $post->save();

    (new LocaleResolver)->setCurrentLocale("en");

    $post->useLocale('fr');
    expect($post->getLocaleToUse())->toBe('fr');
    expect($post->title)->toBe('Bonjour FR');

    $post->resetLocale();

    expect($post->title)->toBe(null); // Pas de traduction dans locale courante
});

//---------------------------------------------------------------------
// translation proxy
//---------------------------------------------------------------------
it('utilise translation proxy pour accès explicite', function () {
    (new LocaleResolver)->setCurrentLocale("fr");
    $post = Post::create(['slug' => 'proxy']);
    $post->title = 'Bonjour FR';
    $post->save();

    (new LocaleResolver)->setCurrentLocale("en");

    $proxy = $post->translation('fr');
    expect($proxy)->toBeInstanceOf(TranslationProxy::class);
    expect($proxy->title)->toBe('Bonjour FR');

    $proxy->content = 'Contenu FR';
    $post->save();

    expect(PostTranslation::where([
        'post_id' => $post->id,
        'locale' => 'fr',
        'content' => 'Contenu FR'
    ])->exists())->toBeTrue();
});

//---------------------------------------------------------------------
// withLocale
//---------------------------------------------------------------------
it('exécute un callback avec une locale forcée et restaure l\'ancienne', function () {
    (new LocaleResolver)->setCurrentLocale("fr");

    $post = Post::create(['slug' => 'with-locale']);
    $post->title = 'Titre initial';
    $post->save();
    (new LocaleResolver)->setCurrentLocale("en");
    config()->set('db-translatable.locale.use_fallback', false);
    $post->withLocale('fr', function ($m) {
        $m->title = 'Bonjour';
        expect($m->title)->toBe('Bonjour');
    });

    // Ancienne locale restaurée (null)
    expect($post->title)->toBe(null);
});

//---------------------------------------------------------------------
// getTranslations
//---------------------------------------------------------------------
it('retourne toutes les traductions ou par clé', function () {
    (new LocaleResolver)->setCurrentLocale("fr");

    $post = Post::create(['slug' => 'translations-test']);
    $post->title = 'Bonjour FR';
    $post->content = 'Contenu FR';
    $post->save();

    $post->translation('en')->title = 'Hello';
    $post->translation('en')->content = 'Content EN';
    $post->save();

    $all = $post->getTranslations();
    expect($all['fr']['title'])->toBe('Bonjour FR');
    expect($all['en']['title'])->toBe('Hello');

    $titles = $post->getTranslations('title');
    expect($titles['fr'])->toBe('Bonjour FR');
    expect($titles['en'])->toBe('Hello');
});

//---------------------------------------------------------------------
// getAvailableLocales
//---------------------------------------------------------------------
it('retourne les locales disponibles', function () {
    (new LocaleResolver)->setCurrentLocale("fr");

    $post = Post::create(['slug' => 'locales-test']);
    $post->title = 'Bonjour FR';
    $post->save();

    $post->translation('en')->title = 'Hello';
    $post->save();

    $locales = $post->getAvailableLocales();
    expect($locales)->toContain('fr');
    expect($locales)->toContain('en');
});

//---------------------------------------------------------------------
// deleteTranslation / deleteTranslations / deleteTranslationsExcept
//---------------------------------------------------------------------
it('supprime une traduction spécifique', function () {
    (new LocaleResolver)->setCurrentLocale("fr");

    $post = Post::create(['slug' => 'delete-one']);
    $post->title = 'FR';
    $post->translation('en')->title = 'EN';
    $post->save();

    $post->deleteTranslation('fr');

    $locales = $post->getAvailableLocales();
    expect($locales)->not->toContain('fr');
    expect($locales)->toContain('en');
});

it('supprime plusieurs traductions sauf celles spécifiées', function () {
    (new LocaleResolver)->setCurrentLocale("fr");

    $post = Post::create(['slug' => 'delete-except']);
    $post->title = 'FR';
    $post->translation('en')->title = 'EN';
    $post->translation('es')->title = 'ES';
    $post->save();

    $post->deleteTranslationsExcept(['en']);

    $locales = $post->getAvailableLocales();
    expect($locales)->toEqual(['en']);
});

it('supprime plusieurs traductions via deleteTranslations', function () {
    (new LocaleResolver)->setCurrentLocale("fr");

    $post = Post::create(['slug' => 'delete-multi']);
    $post->title = 'FR';
    $post->translation('en')->title = 'EN';
    $post->translation('es')->title = 'ES';
    $post->save();

    $post->deleteTranslations(['fr', 'es']);

    $locales = $post->getAvailableLocales();
    expect($locales)->toEqual(['en']);
});
