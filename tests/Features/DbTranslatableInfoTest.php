<?php

use DbTranslatable\Support\LocaleResolver;

use function Pest\Laravel\artisan;

it('affiche les informations de configuration sans erreur', function () {
    // On peut surcharger la config pour le test
    config(['db-translatable.tables.locale_column' => 'language_code']);
    config(['db-translatable.eloquent.autoload' => true]);

    artisan('db-translatable:info')
        // Vérifie le titre
        ->expectsOutput('--- Configuration DbTranslatable ---')
        // Vérifie que notre config spécifique est affichée dans le tableau
        ->expectsOutputToContain('language_code')
        ->expectsOutputToContain('Activé')
        // Vérifie le code de sortie
        ->assertExitCode(0);
});

it('affiche la fall back locale de db-translatable', function () {
    artisan('db-translatable:info')
        ->expectsOutputToContain('Fallback locale')
        ->expectsOutputToContain('| en')
        ->assertExitCode(0);
});
