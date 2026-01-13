<?php

use DbTranslatable\Support\LocaleResolver;
use DbTranslatable\Tests\TestCase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\ExpectationFailedException;

use Illuminate\Container\Container;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Facade;
/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| Pour un package Laravel, Pest doit être lié à une classe TestCase
| basée sur Orchestra\Testbench\TestCase.
|
| Cela permet de charger une application Laravel minimale,
| sans dépendre d'une vraie application Laravel.
|
*/

uses(TestCase::class)->in(__DIR__);
uses(TestCase::class, RefreshDatabase::class)->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| Etendre l'API d'expectation de Pest si nécessaire.
| Exemple ci-dessous purement démonstratif.
|
*/

expect()->extend('toBeOne', function () {
  return $this->toBe(1);
});


/*
|--------------------------------------------------------------------------
| Helper Functions
|--------------------------------------------------------------------------
|
| Fonctions globales pour les tests,
| utiles pour factoriser du code répétitif.
|
| À utiliser avec parcimonie.
|
*/
