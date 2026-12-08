<?php

use DbTranslatable\Support\LocaleResolver;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Config;

beforeEach(function () {
    // On réinitialise la config avant chaque test pour éviter les effets de bord
    Config::set('db-translatable.locale.default', 'fr');
});

/**
 * TESTS DU DRIVER STATIC
 */
test('il peut résoudre la locale via le driver static', function () {
    Config::set('db-translatable.locale.driver', 'static');
    Config::set('db-translatable.locale.drivers.static.value', 'en');

    expect((new LocaleResolver)->current())->toBe('en');
});

test('il peut modifier la locale en mode static', function () {
    Config::set('db-translatable.locale.driver', 'static');

    (new LocaleResolver)->setCurrentLocale('es');

    expect(Config::get('db-translatable.locale.drivers.static.value'))->toBe('es');
    expect(db_translatable()->current())->toBe('es');
});

/**
 * TESTS DU DRIVER SESSION
 */
test('il peut résoudre la locale via le driver session', function () {
    Config::set('db-translatable.locale.driver', 'session');
    Config::set('db-translatable.locale.drivers.session.key', 'locale_key');

    Session::put('locale_key', 'it');

    expect((new LocaleResolver)->current())->toBe('it');
});

test('il peut modifier la locale en mode session', function () {
    Config::set('db-translatable.locale.driver', 'session');
    Config::set('db-translatable.locale.drivers.session.key', 'locale_key');

    (new LocaleResolver)->setCurrentLocale('de');

    expect(Session::get('locale_key'))->toBe('de');
});

/**
 * TESTS DU DRIVER COOKIE
 */
test('il peut résoudre la locale via le driver cookie', function () {
    Config::set('db-translatable.locale.driver', 'cookie');
    Config::set('db-translatable.locale.drivers.cookie.key', 'lang_cookie');

    // Simulation d'un cookie entrant
    request()->cookies->set('lang_cookie', 'pt');

    expect((new LocaleResolver)->current())->toBe('pt');
});

test('il peut modifier la locale en mode cookie (queue)', function () {
    Config::set('db-translatable.locale.driver', 'cookie');
    Config::set('db-translatable.locale.drivers.cookie.key', 'lang_cookie');

    (new LocaleResolver)->setCurrentLocale('es');

    // Laravel met le cookie en file d'attente (queued)
    expect(Cookie::queued('lang_cookie')?->getValue())->toBe('es');
});

/**
 * TESTS DE FALLBACK ET EXCEPTIONS
 */
test('il retourne la locale par défaut si le driver est vide', function () {
    Config::set('db-translatable.locale.driver', 'session');
    Config::set('db-translatable.locale.default', 'fr');
    // Session est vide ici

    expect((new LocaleResolver)->current())->toBe('fr');
});

test('il lance une exception si aucune locale ne peut être résolue', function () {
    Config::set('db-translatable.locale.driver', 'static');
    Config::set('db-translatable.locale.drivers.static.value', null);
    Config::set('db-translatable.locale.default', null);

    (new LocaleResolver)->current();
})->throws(RuntimeException::class, "La locale courante n'a pas pu être résolue !");

it('respecte l option allow_unknown', function () {
    config([
        'db-translatable.locale.allowed' => ['fr'],
        'db-translatable.locale.allow_unknown' => false
    ]);

    // Doit échouer
    expect(fn () => db_translatable()->setCurrentLocale('en'))
        ->toThrow(\InvalidArgumentException::class);

    // Doit passer si on change la config
    config(['db-translatable.locale.allow_unknown' => true]);
    db_translatable()->setCurrentLocale('en');

    expect(db_translatable()->current())->toBe('en');
});
