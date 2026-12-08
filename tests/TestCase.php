<?php

namespace DbTranslatable\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use DbTranslatable\DbTranslatableServiceProvider;

/**
 * Classe de base pour les tests du package.
 * Elle permet d'initialiser une application Laravel minimale
 * via Orchestra Testbench.
 */
abstract class TestCase extends Orchestra
{
    /**
     * Enregistre les Service Providers du package.
     *
     * @param \Illuminate\Foundation\Application $app
     * @return array
     */
    protected function getPackageProviders($app): array
    {
        return [
            DbTranslatableServiceProvider::class,
        ];
    }

    /**
     * Configuration spécifique à l'environnement de test.
     *
     * @param \Illuminate\Foundation\Application $app
     * @return void
     */
    protected function defineEnvironment($app): void
    {
        // Charger le fichier de config réel de votre package
        $packageConfig = require __DIR__ . '/../src/config/db-translatable.php';

        $app['config']->set('app.locale', 'fr');

        // L'injecter dans l'application de test
        $app['config']->set('db-translatable', $packageConfig);

        // Utilisation d'une base SQLite en mémoire pour les tests
        $app['config']->set('database.default', 'testing');

        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
    }

    protected function defineDatabaseMigrations()
    {
        $this->loadMigrationsFrom(__DIR__ . '/Fixtures/migrations');
    }
}
