<?php

use DbTranslatable\Tests\Fixtures\Models\Post;

use DbTranslatable\Support\LocaleResolver;
use Illuminate\Container\Container;
use Illuminate\Support\Facades\Facade;

it('retourne la locale courante', function () {
  $resolver = new LocaleResolver();
  $callable = fn() => app()->getLocale();
  $resolver->setCurrentLocale($callable);

  app()->setLocale(locale: 'fr');
  expect($resolver->current())->toBe('fr');
});

it('permet de changer la locale avec setCurrentLocale', function () {
  $resolver = new LocaleResolver();
  $resolver->setCurrentLocale('en');
  expect($resolver->current())->toBe('en');
});

it('retourne la locale fallback', function () {
  $resolver = new LocaleResolver();
  expect($resolver->fallback())->toBe('en');
});

it('indique si le fallback est activé', function () {
  $resolver = new LocaleResolver();
  expect($resolver->useFallback())->toBeTrue();
});

it('indique si le mode strict est activé', function () {
  $resolver = new LocaleResolver();
  expect($resolver->strict())->toBeFalse();
});

it('resolve retourne current si la traduction existe', function () {
  $resolver = new LocaleResolver();
  $callable = fn() => app()->getLocale();
  $resolver->setCurrentLocale($callable);

  app()->setLocale(locale: 'fr');
  expect($resolver->resolve(true))->toBe('fr');

  app()->setLocale(locale: 'en');
  expect($resolver->resolve(true))->toBe('en');
});

it('resolve retourne fallback si la traduction n’existe pas', function () {
  $resolver = new LocaleResolver();
  expect($resolver->resolve(false))->toBe('en');
});

it('resolve lève une exception si strict activé et traduction manquante', function () {
  // Activer strict
  config()->set('db-translatable.locale.strict', true);
  config()->set('db-translatable.locale.fallback', value: null);

  $resolver = new LocaleResolver();

  // Tester que l'exception est bien levée
  expect(fn() => $resolver->resolve(false))
    ->toThrow(\RuntimeException::class);
});


it('utilise le fallback si la traduction est absente', function () {
  config()->set('db-translatable.locale.use_fallback', true);
  config()->set('db-translatable.locale.fallback', 'en');

  app()->setLocale('en');
  $post = Post::create(['slug' => 'fallback']);
  $post->title = 'Hello';
  $post->save();

  app()->setLocale('fr');
  expect($post->title)->toBe('Hello');
});
