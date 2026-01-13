<?php

use Illuminate\Database\Capsule\Manager as Capsule;

// ⚡ Setup Capsule pour tests standalone
// $capsule = new Capsule;
// $capsule->addConnection([
//   'driver' => 'sqlite',
//   'database' => ':memory:',
//   'prefix' => '',
// ]);
// $capsule->setAsGlobal();
// $capsule->bootEloquent();

// 📂 Dossier des migrations
$migrationsPath = __DIR__ . '/migrations';
$migrationFiles = glob($migrationsPath . '/*.php');

/*
|--------------------------------------------------------------------------
| Setup / Teardown global pour Pest
|--------------------------------------------------------------------------
|
| Avant chaque test : on exécute toutes les migrations (`up`)
| Après chaque test : on rollback toutes les migrations (`down`)
|
*/

beforeEach(function () use ($migrationFiles) {
  foreach ($migrationFiles as $file) {
    require_once $file;

    $classes = get_declared_classes();
    $class = end($classes); // dernière classe déclarée (la migration)

    if (class_exists($class)) {
      (new $class())->up();
    }
  }
});

afterEach(function () use ($migrationFiles) {
  // Inverser l’ordre pour rollback propre
  foreach (array_reverse($migrationFiles) as $file) {
    $classes = get_declared_classes();
    $class = end($classes);

    if (class_exists($class)) {
      (new $class())->down();
    }
  }
});
