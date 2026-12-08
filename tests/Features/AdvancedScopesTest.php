<?php

use DbTranslatable\Facades\LocaleResolver;
use DbTranslatable\Tests\Fixtures\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    LocaleResolver::setCurrentLocale("fr");

    // Post 1 : FR + EN
    $post1 = Post::create(['slug' => 'article-1', 'order' => 1, 'price' => 10]);
    $post1->translations()->createMany([
        ['locale' => 'fr', 'title' => 'Bonjour le monde', 'content' => 'Contenu Français', 'nb' => 5, 'status' => 'draft', 'published_at' => now()],
        ['locale' => 'en', 'title' => 'Hello World', 'content' => 'English Content', 'nb' => 10, 'status' => 'draft', 'published_at' => now()],
    ]);

    // Post 2 : FR + EN + DE
    $post2 = Post::create(['slug' => 'article-2', 'order' => 2, 'price' => 10]);
    $post2->translations()->createMany([
        ['locale' => 'fr', 'title' => 'Au revoir', 'content' => 'Contenu FR Français 2', 'nb' => 15, 'status' => 'draft', 'published_at' => now()],
        ['locale' => 'en', 'title' => 'Goodbye', 'content' => 'English Content 2', 'nb' => 20, 'status' => 'draft', 'published_at' => now()],
        ['locale' => 'de', 'title' => 'Auf Wiedersehen', 'content' => 'Deutscher Inhalt', 'nb' => 25, 'status' => 'draft', 'published_at' => now()],
    ]);

    // Post 3 : Seulement FR (traduction incomplète)
    $post3 = Post::create(['slug' => 'article-3', 'order' => 3, 'price' => 10]);
    $post3->translations()->create([
        'locale' => 'fr',
        'title' => 'Titre incomplet',
        'content' => null, // Content vide
        'nb' => 30,
        'status' => 'draft',
        'published_at' => now()
    ]);

    // Post 4 : Seulement EN
    $post4 = Post::create(['slug' => 'article-4', 'order' => 4, 'price' => 10]);
    $post4->translations()->create([
        'locale' => 'en',
        'title' => 'Only English',
        'content' => 'Only EN content',
        'nb' => 35,
        'status' => 'draft',
        'published_at' => now()
    ]);

    // Post 5 : Aucune traduction
    Post::create(['slug' => 'article-5', 'order' => 5, 'price' => 10]);
});

/* ============================================
 * TESTS STRICT SCOPES (sans fallback)
 * ============================================ */

it('filtre strictement par locale avec whereStrictT', function () {
    // En FR strict, on ne doit pas trouver "Hello World"
    expect(Post::whereStrictT('title', 'Hello World', null, 'en')->count())->toBe(1);
    expect(Post::whereStrictT('title', 'Hello World', null, 'fr')->count())->toBe(0);
});

it('utilise whereStrictSmart pour détecter automatiquement les colonnes traduites', function () {
    expect(Post::whereStrictSmart('slug', 'article-1')->count())->toBe(1);
    expect(Post::whereStrictSmart('title', 'Hello World', null, 'en')->count())->toBe(1);
});

it('désactive les fallbacks avec withoutFallbacks', function () {
    // Avec fallback (comportement par défaut)
    LocaleResolver::setCurrentLocale('de');
    config(["db-translatable.locale.map_fallbacks" => null]);
    config(["db-translatable.locale.fallback" => ['en', 'fr']]);
    config(["db-translatable.eloquent.use_fallback_in_scopes" => true]);

    // Post 1 n'a pas de trad DE, mais a EN/FR en fallback
    expect(Post::whereT('title', 'Hello World')->count())->toBe(1);

    // Sans fallback, on ne trouve rien
    expect(Post::withoutFallbacks()->whereT('title', 'Hello World')->count())->toBe(0);
});

it('combine withoutFallbacks avec plusieurs scopes', function () {
    LocaleResolver::setCurrentLocale('en');

    $results = Post::withoutFallbacks()
        ->whereStrictT('title', 'LIKE', '%Hello%')
        ->orderByStrictT('nb', 'asc')
        ->get();

    expect($results)->toHaveCount(1);
    expect($results->first()->slug)->toBe('article-1');
});

/* ============================================
 * TESTS WHERE IN / NOT IN
 * ============================================ */

it('filtre avec whereInT', function () {
    $results = Post::whereInT('title', ['Bonjour le monde', 'Au revoir'])->get();
    expect($results)->toHaveCount(2);
});

it('filtre avec whereNotInT', function () {
    $results = Post::whereNotInT('title', ['Bonjour le monde'])->get();
    expect($results->pluck('slug'))->toContain('article-2', 'article-3');
});

it('utilise whereInSmart pour détecter le type de colonne', function () {
    expect(Post::whereInSmart('slug', ['article-1', 'article-2'])->count())->toBe(2);
    expect(Post::whereInSmart('title', ['Bonjour le monde'], null, 'fr')->count())->toBe(1);
});

/* ============================================
 * TESTS LIKE / SEARCH
 * ============================================ */

it('recherche avec whereLikeT', function () {
    $results = Post::whereLikeT('title', '%Bonjour%')->get();
    expect($results)->toHaveCount(1);
    expect($results->first()->slug)->toBe('article-1');
});

it('recherche avec searchT (wrapper de LIKE)', function () {
    $results = Post::searchT('content', 'Français')->get();
    expect($results)->toHaveCount(2);
});

it('recherche dans plusieurs colonnes avec searchAnyT', function () {
    $results = Post::searchAnyT(['title', 'content'], 'Bonjour')->get();
    expect($results)->toHaveCount(1);
});

it('utilise searchSmart pour détecter le type de colonne', function () {
    expect(Post::searchSmart('slug', 'article')->count())->toBe(5);
    expect(Post::searchSmart('title', 'Bonjour')->count())->toBe(1);
});

/* ============================================
 * TESTS BETWEEN
 * ============================================ */

it('filtre avec whereBetweenT', function () {
    $results = Post::withFallbacks()->forLocale("en")->whereBetweenT('nb', [10, 25])->get();
    expect($results)->toHaveCount(2); // Post 1 (EN), Post 2 (FR, EN, DE)
});

it('filtre avec whereBetweenT avec fallbacks', function () {
    $results = Post::withFallbacks()->forLocale("en")->whereBetweenT('nb', [10, 25])->get();
    expect($results)->toHaveCount(2); // Post 1 (EN), Post 2 (FR, EN, DE)
});

it('filtre avec whereNotBetweenT', function () {
    $results = Post::whereNotBetweenT('nb', [10, 25])->get();
    expect($results)->toHaveCount(2); // Post 1 (FR:5), Post 3 (FR:30), Post 4 (EN:35)
});

it('utilise whereBetweenSmart', function () {
    expect(Post::whereBetweenSmart('order', [1, 3])->count())->toBe(3);
    expect(Post::whereBetweenSmart('nb', [5, 15])->count())->toBe(2);
});

/* ============================================
 * TESTS WHERE ANY / WHERE ALL
 * ============================================ */

it('filtre avec whereAnyT (OR)', function () {
    $results = Post::whereAnyT(['title', 'content'], 'LIKE', '%Français%')->get();
    expect($results)->toHaveCount(2);
});

it('filtre avec whereAllT (AND)', function () {
    db_translatable()->setCurrentLocale('en');
    $results = Post::forLocale('en')->whereAllT(['content'], 'LIKE', '%Content%')->get();
    expect($results)->toHaveCount(3); // Posts 1 et 2 en anglais
});

it('filtre 2 avec whereT (AND)', function () {
    db_translatable()->setCurrentLocale('en');
    $results = Post::forLocale('en')->whereNotNullT('content')->get();
    expect($results)->toHaveCount(3); // Posts 1, 2, et 4
});

it('utilise whereAnySmart', function () {
    $results = Post::whereAnySmart(['slug', 'title'], 'article-1')->get();
    expect($results)->toHaveCount(1);
});

/* ============================================
 * TESTS ORDER BY / GROUP BY
 * ============================================ */

it('trie avec orderByT', function () {
    // config(["db-translatable.eloquent.use_fallback_in_scopes" => true]);
    $results = Post::withFallbacks()->orderByT('title', 'asc')->whereNotNullT('title')->get();
    expect($results->first()->slug)->toBe('article-2');
});

it('trie avec orderByStrictT', function () {
    $results = Post::orderByStrictT('nb', 'desc', 'en')->get();
    // En EN strict : Post 4 (35), Post 2 (20), Post 1 (10)
    expect($results->first()->slug)->toBe('article-4');
});

it('groupe avec groupByT', function () {
    $results = Post::selectRaw('COUNT(*) as count')
        ->groupByT('title')
        ->get();

    expect($results->count())->toBeGreaterThan(0);
});

it('utilise orderBySmart', function () {
    $results = Post::orderBySmart('order', 'asc')->get();
    expect($results->first()->order)->toBe(1);

    $results2 = Post::orderBySmart('title', 'asc', 'fr')->get();
    $results3 = Post::orderBySmart('title', 'desc', 'fr')->get();
    expect($results2->first()->slug)->toBe('article-4');
    expect($results3->first()->slug)->toBe('article-3');
});

/* ============================================
 * TESTS LATEST / OLDEST
 * ============================================ */

it('trie avec latestT si timestamps sur traductions', function () {

    // On récupère l'article 4 et on force sa date de traduction dans le futur
    $post4 = Post::where('order', 4)->first();

    // On accède à la ligne de traduction directement
    $post4->translation('en')->updated_at = now()->addMinutes(10);
    $post4->translation('en')->save();

    config(["db-translatable.eloquent.use_fallback_in_scopes" => true]);
    $results = Post::latestT('updated_at')->get();
    expect($results)->toHaveCount(5);
    expect($results->first()->order)->toBe(4);
});

it('utilise latestSmart pour détecter le type', function () {
    config(["db-translatable.eloquent.use_fallback_in_scopes" => true]);
    Post::where('order', 5)->update([
        'created_at' => now()->addMinutes(20)
    ]);
    $results = Post::latestSmart('created_at')->get();
    expect($results->first()->order)->toBe(5); // Le plus récent
});

/* ============================================
 * TESTS HAS TRANSLATION
 * ============================================ */

it('vérifie si une traduction existe avec hasTranslation', function () {
    expect(Post::hasTranslation('fr')->count())->toBe(3); // Posts 1, 2, 3
    expect(Post::hasTranslation('en')->count())->toBe(3); // Posts 1, 2, 4
    expect(Post::hasTranslation('de')->count())->toBe(1); // Post 2
});

it('vérifie l\'absence de traduction avec doesntHaveTranslation', function () {
    expect(Post::doesntHaveTranslation('de')->count())->toBe(4);
});

it('vérifie plusieurs traductions avec hasTranslations', function () {
    // Doit avoir FR ET EN
    expect(Post::hasTranslations(['fr', 'en'])->count())->toBe(2); // Posts 1, 2
});

it('vérifie au moins une traduction avec hasAnyTranslation', function () {
    // Doit avoir FR OU EN OU DE
    expect(Post::hasAnyTranslation(['fr', 'en', 'de'])->count())->toBe(4); // Posts 1, 2, 3, 4
});

/* ============================================
 * TESTS COMPLETENESS
 * ============================================ */

it('vérifie la complétude avec whereTranslationComplete', function () {
    // Post 3 a title mais pas content en FR
    expect(Post::whereTranslationComplete('fr')->count())->toBe(2); // Posts 1, 2
});

it('vérifie la complétude partielle avec whereTranslationPartial', function () {
    // Post 3 a au moins title rempli
    expect(Post::whereTranslationPartial('fr')->count())->toBe(3); // Posts 1, 2, 3
});

it('vérifie les traductions vides avec whereTranslationEmpty', function () {
    // Aucun post n'a TOUTES les colonnes vides
    expect(Post::whereTranslationEmpty('fr')->count())->toBe(0);
});

it('vérifie si une colonne est traduite avec whereColumnTranslated', function () {
    expect(Post::whereColumnTranslated('content', 'fr')->count())->toBe(2); // Posts 1, 2
});

it('vérifie si une colonne n\'est pas traduite avec whereColumnNotTranslated', function () {
    expect(Post::whereColumnNotTranslated('content', 'fr')->count())->toBe(1); // Post 3
});

it('vérifie plusieurs colonnes avec whereColumnsTranslated', function () {
    // title ET content remplis
    expect(Post::whereColumnsTranslated(['title', 'content'], 'fr')->count())->toBe(2);
});

it('vérifie au moins une colonne avec whereAnyColumnTranslated', function () {
    // title OU content rempli
    expect(Post::whereAnyColumnTranslated(['title', 'content'], 'fr')->count())->toBe(3);
});

/* ============================================
 * TESTS COUNT
 * ============================================ */

it('compte les traductions avec withTranslationCount', function () {
    $results = Post::withTranslationCount()->get();

    expect($results->first(fn ($p) => $p->slug === 'article-1')->translations_count)->toBe(2);
    expect($results->first(fn ($p) => $p->slug === 'article-2')->translations_count)->toBe(3);
    expect($results->first(fn ($p) => $p->slug === 'article-5')->translations_count)->toBe(0);
});

it('filtre par nombre exact de traductions avec hasExactlyTranslations', function () {
    expect(Post::hasExactlyTranslations(2)->count())->toBe(1); // Post 1
    expect(Post::hasExactlyTranslations(3)->count())->toBe(1); // Post 2
});

it('filtre par nombre minimum de traductions avec hasMinTranslations', function () {
    expect(Post::hasMinTranslations(2)->count())->toBe(2); // Posts 1, 2
});

it('filtre par nombre maximum de traductions avec hasMaxTranslations', function () {
    expect(Post::hasMaxTranslations(1)->count())->toBe(3); // Posts 3, 4, 5
});

/* ============================================
 * TESTS COMBINÉS
 * ============================================ */

it('combine plusieurs scopes complexes', function () {
    $results = Post::hasTranslation('fr')
        ->whereTranslationComplete('fr')
        ->whereT('nb', '>', 10)
        ->orderByT('title', 'asc')
        ->get();

    expect($results)->toHaveCount(1);
    expect($results->first()->slug)->toBe('article-2');
});

it('combine strict et fallback scopes', function () {
    LocaleResolver::setCurrentLocale('de');
    config(["db-translatable.locale.map_fallbacks" => null]);
    config(["db-translatable.locale.fallback" => ['en', 'fr']]);;
    config(["db-translatable.eloquent.use_fallback_in_scopes" => true]);

    // Avec fallback
    $withFallback = Post::whereT('title', 'LIKE', '%World%')->count();
    expect($withFallback)->toBe(1); // Trouve via fallback EN

    // Sans fallback (strict)
    $withoutFallbacks = Post::whereStrictT('title', 'LIKE', '%World%')->count();
    expect($withoutFallbacks)->toBe(0); // Ne trouve rien en DE
});

it('combine smart scopes pour une recherche avancée', function () {

    $results = Post::whereSmart('order', '>', 1)
        ->whereAnySmart(['title', 'content'], 'LIKE', '%Français%')
        ->whereTranslationComplete('fr')
        ->orderBySmart('order', 'asc')
        ->get();

    expect($results)->toHaveCount(1);
    expect($results->first()->slug)->toBe('article-2');
});
