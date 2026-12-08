<?php

use DbTranslatable\Facades\LocaleResolver;
use DbTranslatable\Tests\Fixtures\Models\Post;
use DbTranslatable\Tests\Fixtures\Models\PostTranslation;
use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Testing\RefreshDatabase;

// 1. Indique à Pest d'utiliser le rafraîchissement de base de données
uses(RefreshDatabase::class);

beforeEach(function () {
    LocaleResolver::setCurrentLocale("fr");

    // Création de données de test
    $post1 = Post::create(['slug' => 'article-1']);
    $post1->title = 'Bonjour le monde';
    $post1->content = 'Contenu Français';
    $post1->nb = 5;
    $post1->save();

    $post2 = Post::create(['slug' => 'article-2', 'order' => 5]);
    $post2->title = 'ABena';
    $post2->nb = 11;

    $post2->content = 'French Content';

    // On force manuellement une autre langue pour le test de locale
    $post2->translations()->create([
        'locale' => 'en',
        'title' => 'Hello World',
        'content' => 'English Content'
    ]);
    $post2->save();
});

it('filtre par attribut traduit avec whereT', function () {
    $results = Post::whereT('title', 'Bonjour le monde')->get();

    expect($results)->toHaveCount(1);
    expect($results->first()->slug)->toBe('article-1');
});

it('filtre avec des opérateurs personnalisés dans whereT', function () {
    $results = Post::whereT('title', 'like', '%Bonjouddr%')->orWhereSmart('title', 'like', '%Bonjour%')->get();

    expect($results)->toHaveCount(1);
});

it('filtre par locale spécifique avec whereT', function () {
    // En 'fr' par défaut, post-2 n'a pas "Hello World"
    expect(Post::whereT('title', 'Hello World')->count())->toBe(0);

    // En précisant la locale 'en'
    expect(Post::whereT('title', 'Hello World', null, 'en')->count())->toBe(1);
});

it('exclut des résultats avec whereNotT', function () {
    // On a 2 posts, un seul s'appelle 'Bonjour le monde' en FR
    $results = Post::whereNotT('title', 'Bonjour le monde')->get();

    expect($results)->toHaveCount(1);
    expect($results->first()->slug)->toBe('article-2');
});

it('gère les recherches Null / Not Null sur les traductions', function () {
    $post = Post::create(['slug' => 'no-content']);
    $post->title = 'Titre seul';
    $post->save();

    expect(Post::whereNullT('content')->count())->toBe(1);
    expect(Post::whereNotNullT('content')->count())->toBe(2);
});

it('trie les résultats par un champ traduit avec orderByT', function () {
    LocaleResolver::setCurrentLocale("fr");
    // article-1: Bonjour, article-2: (vide en FR) -> post2 sera null
    $results = Post::orderByT('title', 'asc')->get();

    expect($results->first()->slug)->toBe('article-2'); // Abena en premier en
    expect($results->last()->slug)->toBe('article-1');
});

/* --- TESTS SMART SCOPES --- */

it('bascule intelligemment entre table principale et traduction avec whereSmart', function () {
    // 'slug' est sur la table principale (posts)
    expect(Post::whereSmart('slug', 'article-1')->count())->toBe(1);

    // 'title' est sur la table de traduction (post_translations)
    expect(Post::whereSmart('title', 'Bonjour le monde')->count())->toBe(1);
});

it('utilise whereBetweenSmart sur des colonnes traduites ou non', function () {
    // Note: Pour tester Between sur 'posts', il faudrait un champ numérique ou date.
    // Testons sur la table de traduction (title n'est pas idéal mais pour la structure) :
    $results = Post::whereBetweenT('nb', [1, 10])->get();
    expect($results)->toHaveCount(1);
});

it('effectue une recherche groupée avec whereAnySmart', function () {
    // Cherche dans slug (main) OU title (trad)
    $results = Post::whereAnySmart(['slug', 'title'], 'article-1')->get();
    expect($results)->toHaveCount(1);

    $results2 = Post::whereAnySmart(['slug', 'title'], 'Bonjour le monde')->get();
    expect($results2)->toHaveCount(1);
});

it('combine plusieurs scopes smart', function () {
    $query = Post::whereSmart('slug', 'article-1')
        ->whereSmart('title', 'like', '%Bonjour%');

    expect($query->count())->toBe(1);
});
