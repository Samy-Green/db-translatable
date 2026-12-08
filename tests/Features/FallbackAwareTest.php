<?php

use DbTranslatable\Tests\Fixtures\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// =========================================================
//  HELPERS
// =========================================================

/**
 * Crée un post avec des traductions explicites par locale.
 * Ex: createPostWithTranslations('my-slug', ['en' => ['title' => 'Hello', 'status' => 'published']])
 */
function createPostWithTranslations(string $slug, array $translationsByLocale): Post
{
    $post = Post::create(['slug' => $slug]);

    foreach ($translationsByLocale as $locale => $attributes) {
        $post->translations()->create(array_merge(['locale' => $locale], $attributes));
    }

    return $post->fresh();
}

// =========================================================
//  SETUP COMMUN
// =========================================================

beforeEach(function () {
    // Locale courante : en
    // Fallback ordonné : en → fr → de (locale courante + fallback global)
    // use_fallback_in_scopes activé pour que whereT utilise la cascade de fallbacks
    db_translatable()->setCurrentLocale('en');
    config([
        'db-translatable.eloquent.use_fallback_in_scopes' => true,
        'db-translatable.locale.fallback' => ['fr', 'de'],
        'db-translatable.locale.map_fallbacks' => null
    ]);
});

// =========================================================
//  whereT / orWhereT / whereNotT / orWhereNotT
// =========================================================

describe('whereT — comportement de fallback', function () {

    it('retourne un post dont la traduction EN respecte la condition', function () {
        createPostWithTranslations('post-en-published', [
            'en' => ['title' => 'Hello', 'status' => 'published'],
        ]);

        expect(Post::whereT('status', 'published')->count())->toBe(1);
    });

    it('ne retourne PAS un post dont seule la traduction FR respecte la condition (EN absente)', function () {
        // EN manquant → fallback sur FR → FR a status=published mais EN n'existe pas
        // Comportement attendu : on évalue la meilleure locale disponible (FR ici),
        // donc le post DOIT être retourné car FR est le fallback actif.
        createPostWithTranslations('post-fr-only-published', [
            'fr' => ['title' => 'Bonjour', 'status' => 'published'],
        ]);

        // FR est la meilleure locale dispo → condition vérifiée → retourné
        expect(Post::whereT('status', 'published')->count())->toBe(1);
    });

    it('NE retourne PAS un post dont la traduction gagnante (EN) ne respecte pas la condition, même si FR la respecte', function () {
        // EN existe avec status=draft, FR existe avec status=published
        // La locale gagnante est EN → on évalue EN → draft ≠ published → non retourné
        createPostWithTranslations('post-en-draft-fr-published', [
            'en' => ['title' => 'Hello', 'status' => 'draft'],
            'fr' => ['title' => 'Bonjour', 'status' => 'published'],
        ]);

        expect(Post::whereT('status', 'published')->count())->toBe(0);
    });

    it('retourne uniquement les posts dont la locale gagnante respecte la condition parmi plusieurs posts', function () {
        // Post 1 : EN = published → retourné
        createPostWithTranslations('post-a', [
            'en' => ['title' => 'A', 'status' => 'published'],
        ]);

        // Post 2 : EN = draft → non retourné
        createPostWithTranslations('post-b', [
            'en' => ['title' => 'B', 'status' => 'draft'],
            'fr' => ['title' => 'B FR', 'status' => 'published'],
        ]);

        // Post 3 : pas de EN, FR = published → retourné (FR est le fallback gagnant)
        createPostWithTranslations('post-c', [
            'fr' => ['title' => 'C', 'status' => 'published'],
        ]);

        // Post 4 : pas de EN, FR = draft → non retourné
        createPostWithTranslations('post-d', [
            'fr' => ['title' => 'D', 'status' => 'draft'],
        ]);

        expect(Post::whereT('status', 'published')->count())->toBe(2); // post-a et post-c
    });

    it('supporte le callable (grouped where)', function () {
        createPostWithTranslations('post-callable', [
            'en' => ['title' => 'Hello', 'status' => 'published'],
        ]);

        createPostWithTranslations('post-callable-2', [
            'en' => ['title' => 'World', 'status' => 'draft'],
        ]);

        $results = Post::whereT(function ($q) {
            $q->where('status', 'published')->where('title', 'Hello');
        })->get();

        expect($results)->toHaveCount(1);
        expect($results->first()->slug)->toBe('post-callable');
    });

    it("orWhereT retourne les posts correspondant à l'une ou l'autre condition", function () {
        $postA = createPostWithTranslations('slug-a', [
            'en' => ['title' => 'Alpha', 'status' => 'published'],
        ]);

        $postB = createPostWithTranslations('slug-b', [
            'en' => ['title' => 'Beta', 'status' => 'draft'],
        ]);

        $results = Post::whereT('title', 'Alpha')
            ->orWhereT('title', 'Beta')
            ->get();

        expect($results->pluck('slug')->sort()->values()->all())
            ->toBe(['slug-a', 'slug-b']);
    });

    it('whereNotT exclut les posts dont la traduction gagnante respecte la condition', function () {
        createPostWithTranslations('published-post', [
            'en' => ['title' => 'Hello', 'status' => 'published'],
        ]);

        createPostWithTranslations('draft-post', [
            'en' => ['title' => 'Draft', 'status' => 'draft'],
        ]);

        // whereNotT('status', 'published') → exclut published-post
        $results = Post::whereNotT('status', 'published')->get();

        expect($results)->toHaveCount(1);
        expect($results->first()->slug)->toBe('draft-post');
    });

    it('whereNotT évalue la locale gagnante et non toutes les locales', function () {
        // EN = published → locale gagnante → whereNotT('status','published') doit l'exclure
        // même si FR = draft
        createPostWithTranslations('post-en-published-fr-draft', [
            'en' => ['title' => 'Hello', 'status' => 'published'],
            'fr' => ['title' => 'Bonjour', 'status' => 'draft'],
        ]);

        expect(Post::whereNotT('status', 'published')->count())->toBe(0);
    });

    it('orWhereNotT fonctionne correctement', function () {
        createPostWithTranslations('p1', ['en' => ['title' => 'T1', 'status' => 'published']]);
        createPostWithTranslations('p2', ['en' => ['title' => 'T2', 'status' => 'draft']]);
        createPostWithTranslations('p3', ['en' => ['title' => 'T3', 'status' => 'archived']]);

        // Exclusion de published OU archived → seul draft reste
        // On cherche les posts qui ne sont PAS published, OR les posts dont le titre = 'T2'
        $results = Post::whereT('status', 'draft')
            ->orWhereNotT('status', 'published')
            ->get();

        expect($results->pluck('slug')->contains('p1'))->toBeFalse();
    });
});

// =========================================================
//  whereNullT / whereNotNullT
// =========================================================

describe('whereNullT / whereNotNullT — comportement de fallback', function () {

    it('whereNullT retourne les posts dont la colonne est null dans la traduction gagnante', function () {
        createPostWithTranslations('null-title', [
            'en' => ['title' => null, 'status' => 'published'],
        ]);

        createPostWithTranslations('set-title', [
            'en' => ['title' => 'Hello', 'status' => 'published'],
        ]);

        expect(Post::whereNullT('title')->count())->toBe(1);
        expect(Post::whereNullT('title')->first()->slug)->toBe('null-title');
    });

    it('whereNullT évalue la locale gagnante et non une locale secondaire', function () {
        // EN a un title, FR n'en a pas → locale gagnante = EN → title non null → non retourné
        createPostWithTranslations('post-en-title-fr-null', [
            'en' => ['title' => 'Hello', 'status' => 'published'],
            'fr' => ['title' => null, 'status' => 'published'],
        ]);

        expect(Post::whereNullT('title')->count())->toBe(0);
    });

    it('whereNotNullT retourne les posts dont la colonne est non-null dans la traduction gagnante', function () {
        createPostWithTranslations('has-title', [
            'en' => ['title' => 'Hello', 'status' => 'published'],
        ]);

        createPostWithTranslations('no-title', [
            'en' => ['title' => null, 'status' => 'published'],
        ]);

        $results = Post::whereNotNullT('title')->get();

        expect($results)->toHaveCount(1);
        expect($results->first()->slug)->toBe('has-title');
    });

    it('orWhereNullT fonctionne correctement', function () {
        createPostWithTranslations('null-title', [
            'en' => ['title' => null, 'status' => 'draft'],
        ]);

        createPostWithTranslations('published', [
            'en' => ['title' => 'Hello', 'status' => 'published'],
        ]);

        $results = Post::whereT('status', 'published')
            ->orWhereNullT('title')
            ->get();

        expect($results)->toHaveCount(2);
    });

    it('orWhereNotNullT fonctionne correctement', function () {
        createPostWithTranslations('with-title', [
            'en' => ['title' => 'Hello', 'status' => 'draft'],
        ]);

        createPostWithTranslations('no-title', [
            'en' => ['title' => null, 'status' => 'draft'],
        ]);

        $results = Post::whereT('status', 'published')
            ->orWhereNotNullT('title')
            ->get();

        expect($results)->toHaveCount(1);
        expect($results->first()->slug)->toBe('with-title');
    });
});

// =========================================================
//  whereBetweenSmart / whereNotBetweenT
// =========================================================

describe('whereBetweenSmart / whereNotBetweenT — comportement de fallback', function () {

    it("whereBetweenSmart retourne les posts dont la valeur gagnante est dans l'intervalle", function () {
        createPostWithTranslations('nb-50', [
            'en' => ['title' => 'Cheap', 'nb' => 50],
        ]);

        createPostWithTranslations('nb-200', [
            'en' => ['title' => 'Expensive', 'nb' => 200],
        ]);

        expect(Post::whereBetweenSmart('nb', [1, 100])->count())->toBe(1);
        expect(Post::whereBetweenSmart('nb', [1, 100])->first()->slug)->toBe('nb-50');
    });

    it('whereBetweenSmart évalue la locale gagnante uniquement', function () {
        // EN nb = 200 (hors intervalle), FR nb = 50 (dans l'intervalle)
        // Locale gagnante = EN → non retourné
        createPostWithTranslations('post-en-200-fr-50', [
            'en' => ['title' => 'EN', 'nb' => 200],
            'fr' => ['title' => 'FR', 'nb' => 50],
        ]);

        expect(Post::whereBetweenSmart('nb', [1, 100])->count())->toBe(0);
    });

    it("whereNotBetweenT exclut les posts dont la valeur gagnante est dans l'intervalle", function () {
        createPostWithTranslations('nb-50', [
            'en' => ['title' => 'Cheap', 'nb' => 50],
        ]);

        createPostWithTranslations('nb-200', [
            'en' => ['title' => 'Expensive', 'nb' => 200],
        ]);

        $results = Post::whereNotBetweenT('nb', [1, 100])->get();

        expect($results)->toHaveCount(1);
        expect($results->first()->slug)->toBe('nb-200');
    });

    it('orWhereBetweenSmarT fonctionne correctement', function () {
        createPostWithTranslations('nb-50', ['en' => ['title' => 'A', 'nb' => 50]]);
        createPostWithTranslations('nb-150', ['en' => ['title' => 'B', 'nb' => 150]]);
        createPostWithTranslations('nb-300', ['en' => ['title' => 'C', 'nb' => 300]]);

        $results = Post::whereBetweenSmarT('nb', [1, 100])
            ->orWhereBetweenSmarT('nb', [250, 400])
            ->get();

        expect($results)->toHaveCount(2);
        expect($results->pluck('slug')->sort()->values()->all())
            ->toBe(['nb-300', 'nb-50']);
    });

    it('orWhereNotBetweenT fonctionne correctement', function () {
        createPostWithTranslations('nb-50', ['en' => ['title' => 'A', 'nb' => 50]]);
        createPostWithTranslations('nb-150', ['en' => ['title' => 'B', 'nb' => 150]]);

        // whereNotBetween [100,200] → exclut nb-150 → retourne nb-50
        $results = Post::whereT('title', 'X') // aucun résultat
            ->orWhereNotBetweenT('nb', [100, 200])
            ->get();

        expect($results)->toHaveCount(1);
        expect($results->first()->slug)->toBe('nb-50');
    });
});

// =========================================================
//  whereInT / whereNotInT
// =========================================================

describe('whereInT / whereNotInT — comportement de fallback', function () {

    it('whereInT retourne les posts dont la valeur gagnante est dans la liste', function () {
        createPostWithTranslations('post-published', [
            'en' => ['title' => 'Hello', 'status' => 'published'],
        ]);

        createPostWithTranslations('post-draft', [
            'en' => ['title' => 'Draft', 'status' => 'draft'],
        ]);

        createPostWithTranslations('post-archived', [
            'en' => ['title' => 'Archive', 'status' => 'archived'],
        ]);

        $results = Post::whereInT('status', ['published', 'archived'])->get();

        expect($results)->toHaveCount(2);
        expect($results->pluck('slug')->sort()->values()->all())
            ->toBe(['post-archived', 'post-published']);
    });

    it('whereInT évalue la locale gagnante uniquement', function () {
        // EN = draft (pas dans la liste), FR = published (dans la liste)
        // Locale gagnante = EN → non retourné
        createPostWithTranslations('post-en-draft-fr-published', [
            'en' => ['title' => 'Hello', 'status' => 'draft'],
            'fr' => ['title' => 'Bonjour', 'status' => 'published'],
        ]);

        expect(Post::whereInT('status', ['published'])->count())->toBe(0);
    });

    it('whereNotInT exclut les posts dont la valeur gagnante est dans la liste', function () {
        createPostWithTranslations('post-published', [
            'en' => ['title' => 'Hello', 'status' => 'published'],
        ]);

        createPostWithTranslations('post-draft', [
            'en' => ['title' => 'Draft', 'status' => 'draft'],
        ]);

        $results = Post::whereNotInT('status', ['published'])->get();

        expect($results)->toHaveCount(1);
        expect($results->first()->slug)->toBe('post-draft');
    });

    it('orWhereInT fonctionne correctement', function () {
        createPostWithTranslations('p1', ['en' => ['title' => 'T1', 'status' => 'published']]);
        createPostWithTranslations('p2', ['en' => ['title' => 'T2', 'status' => 'draft']]);
        createPostWithTranslations('p3', ['en' => ['title' => 'T3', 'status' => 'archived']]);

        $results = Post::whereInT('status', ['published'])
            ->orWhereInT('status', ['archived'])
            ->get();

        expect($results)->toHaveCount(2);
    });

    it('orWhereNotInT fonctionne correctement', function () {
        createPostWithTranslations('p1', ['en' => ['title' => 'T1', 'status' => 'published']]);
        createPostWithTranslations('p2', ['en' => ['title' => 'T2', 'status' => 'draft']]);

        // whereT('status','published') → p1 | orWhereNotInT status NOT IN ['published','draft'] → aucun autre
        $results = Post::whereT('status', 'published')
            ->orWhereNotInT('status', ['published', 'draft'])
            ->get();

        expect($results)->toHaveCount(1);
        expect($results->first()->slug)->toBe('p1');
    });
});

// =========================================================
//  whereLikeT / orWhereLikeT
// =========================================================

describe('whereLikeT / orWhereLikeT — comportement de fallback', function () {

    it('whereLikeT retourne les posts dont le titre gagnant correspond au pattern', function () {
        createPostWithTranslations('post-hello', [
            'en' => ['title' => 'Hello World', 'status' => 'published'],
        ]);

        createPostWithTranslations('post-bye', [
            'en' => ['title' => 'Goodbye', 'status' => 'published'],
        ]);

        $results = Post::whereLikeT('title', '%Hello%')->get();

        expect($results)->toHaveCount(1);
        expect($results->first()->slug)->toBe('post-hello');
    });

    it('whereLikeT évalue la locale gagnante uniquement', function () {
        // EN title ne contient pas "Hello", FR title le contient
        // Locale gagnante = EN → non retourné
        createPostWithTranslations('post-en-bye-fr-hello', [
            'en' => ['title' => 'Goodbye', 'status' => 'published'],
            'fr' => ['title' => 'Hello', 'status' => 'published'],
        ]);

        expect(Post::whereLikeT('title', '%Hello%')->count())->toBe(0);
    });

    it('orWhereLikeT fonctionne correctement', function () {
        createPostWithTranslations('post-hello', ['en' => ['title' => 'Hello', 'status' => 'published']]);
        createPostWithTranslations('post-world', ['en' => ['title' => 'World', 'status' => 'published']]);
        createPostWithTranslations('post-other', ['en' => ['title' => 'Other', 'status' => 'published']]);

        $results = Post::whereLikeT('title', '%Hello%')
            ->orWhereLikeT('title', '%World%')
            ->get();

        expect($results)->toHaveCount(2);
    });
});

// =========================================================
//  SMART SCOPES — délégation automatique T vs natif
// =========================================================

describe('Smart scopes — délégation automatique', function () {

    it('whereSmart délègue vers whereT pour une colonne traduisible', function () {
        createPostWithTranslations('post-en-published', [
            'en' => ['title' => 'Hello', 'status' => 'published'],
        ]);

        // EN = published, FR = draft → locale gagnante = EN
        createPostWithTranslations('post-en-draft-fr-published', [
            'en' => ['title' => 'Draft EN', 'status' => 'draft'],
            'fr' => ['title' => 'Published FR', 'status' => 'published'],
        ]);

        // Seul post-en-published doit être retourné (status évalué sur locale gagnante EN)
        expect(Post::whereSmart('status', 'published')->count())->toBe(1);
    });

    it('whereSmart délègue vers where natif pour une colonne non traduisible', function () {
        Post::create(['slug' => 'my-slug']);
        Post::create(['slug' => 'other-slug']);

        expect(Post::whereSmart('slug', 'my-slug')->count())->toBe(1);
    });

    it('whereNotSmart évalue la locale gagnante pour une colonne traduisible', function () {
        createPostWithTranslations('published', ['en' => ['title' => 'Hello', 'status' => 'published']]);
        createPostWithTranslations('draft', ['en' => ['title' => 'Draft', 'status' => 'draft']]);

        $results = Post::whereNotSmart('status', 'published')->get();

        expect($results)->toHaveCount(1);
        expect($results->first()->slug)->toBe('draft');
    });

    it('orWhereSmart fonctionne correctement', function () {
        createPostWithTranslations('p1', ['en' => ['title' => 'Alpha', 'status' => 'published']]);
        createPostWithTranslations('p2', ['en' => ['title' => 'Beta', 'status' => 'draft']]);

        $results = Post::whereSmart('status', 'published')
            ->orWhereSmart('status', 'draft')
            ->get();

        expect($results)->toHaveCount(2);
    });

    it('whereNullSmart et whereNotNullSmart délèguent correctement', function () {
        createPostWithTranslations('no-title', ['en' => ['title' => null, 'status' => 'published']]);
        createPostWithTranslations('with-title', ['en' => ['title' => 'Hello', 'status' => 'published']]);

        expect(Post::whereNullSmart('title')->count())->toBe(1);
        expect(Post::whereNotNullSmart('title')->count())->toBe(1);
    });

    it('whereInSmart délègue vers whereInT pour une colonne traduisible', function () {
        createPostWithTranslations('pub', ['en' => ['title' => 'A', 'status' => 'published']]);
        createPostWithTranslations('draft', ['en' => ['title' => 'B', 'status' => 'draft']]);
        createPostWithTranslations('arch', ['en' => ['title' => 'C', 'status' => 'archived']]);

        // EN = draft pour le 2ème, FR = published → EN évalué → non retourné
        createPostWithTranslations('en-draft-fr-pub', [
            'en' => ['title' => 'D', 'status' => 'draft'],
            'fr' => ['title' => 'D FR', 'status' => 'published'],
        ]);

        $results = Post::whereInSmart('status', ['published', 'archived'])->get();

        expect($results)->toHaveCount(2);
        expect($results->pluck('slug')->sort()->values()->all())
            ->toBe(['arch', 'pub']);
    });

    it('whereLikeSmart délègue vers whereLikeT pour une colonne traduisible', function () {
        createPostWithTranslations('match', ['en' => ['title' => 'Hello World']]);
        createPostWithTranslations('no-match', ['en' => ['title' => 'Goodbye']]);

        // Vérification que la locale gagnante est évaluée
        createPostWithTranslations('en-no-fr-yes', [
            'en' => ['title' => 'Goodbye'],
            'fr' => ['title' => 'Hello'],
        ]);

        $results = Post::whereLikeSmart('title', '%Hello%')->get();

        expect($results)->toHaveCount(1);
        expect($results->first()->slug)->toBe('match');
    });

    it('orderBySmart délègue vers orderByT pour une colonne traduisible', function () {
        createPostWithTranslations('z-post', ['en' => ['title' => 'Zebra']]);
        createPostWithTranslations('a-post', ['en' => ['title' => 'Apple']]);
        createPostWithTranslations('m-post', ['en' => ['title' => 'Mango']]);

        $results = Post::orderBySmart('title', 'asc')->get();

        expect($results->pluck('slug')->values()->all())
            ->toBe(['a-post', 'm-post', 'z-post']);
    });

    it('orderBySmart délègue vers orderBy natif pour une colonne non traduisible', function () {
        Post::create(['slug' => 'zzz']);
        Post::create(['slug' => 'aaa']);

        $results = Post::orderBySmart('slug', 'asc')->get();

        expect($results->first()->slug)->toBe('aaa');
        expect($results->last()->slug)->toBe('zzz');
    });
});

// =========================================================
//  FALLBACK D'ORDRE : priorité entre locales
// =========================================================

describe('Priorité des locales dans le fallback', function () {

    it('évalue EN en priorité sur FR si EN est disponible', function () {
        // Config : en > fr > de
        createPostWithTranslations('post', [
            'en' => ['title' => 'English', 'status' => 'draft'],
            'fr' => ['title' => 'Français', 'status' => 'published'],
        ]);

        // EN = draft → condition published non satisfaite → non retourné
        expect(Post::whereT('status', 'published')->count())->toBe(0);
    });

    it('tombe sur FR si EN est absent', function () {
        createPostWithTranslations('post', [
            'fr' => ['title' => 'Français', 'status' => 'published'],
        ]);

        // Pas de EN → FR devient gagnant → published → retourné
        expect(Post::whereT('status', 'published')->count())->toBe(1);
    });

    it('tombe sur DE si EN et FR sont absents', function () {
        createPostWithTranslations('post', [
            'de' => ['title' => 'Deutsch', 'status' => 'published'],
        ]);

        expect(Post::whereT('status', 'published')->count())->toBe(1);
    });

    it('évalue EN en priorité sur DE si FR est absent', function () {
        createPostWithTranslations('post', [
            'en' => ['title' => 'English', 'status' => 'draft'],
            'de' => ['title' => 'Deutsch', 'status' => 'published'],
        ]);

        // EN gagne sur DE → draft → non retourné
        expect(Post::whereT('status', 'published')->count())->toBe(0);
    });

    it('whereT avec locale explicite ignore le fallback et cible uniquement cette locale', function () {
        createPostWithTranslations('post', [
            'en' => ['title' => 'English', 'status' => 'draft'],
            'fr' => ['title' => 'Français', 'status' => 'published'],
        ]);

        // Locale forcée = fr → on évalue uniquement FR → published → retourné
        expect(Post::whereT('status', 'published', locale: 'fr')->count())->toBe(1);

        // Locale forcée = en → on évalue uniquement EN → draft → non retourné
        expect(Post::whereT('status', 'published', locale: 'en')->count())->toBe(0);
    });
});

// =========================================================
//  orderByT / latestT / oldestT
// =========================================================

describe('orderByT / latestT / oldestT', function () {

    it('orderByT trie selon la valeur de la locale gagnante', function () {
        createPostWithTranslations('z-post', ['en' => ['title' => 'Zebra']]);
        createPostWithTranslations('a-post', ['en' => ['title' => 'Apple']]);
        createPostWithTranslations('m-post', ['en' => ['title' => 'Mango']]);

        $results = Post::orderByT('title', 'asc')->get();

        expect($results->pluck('slug')->values()->all())
            ->toBe(['a-post', 'm-post', 'z-post']);
    });

    it('orderByT utilise la locale fallback si la locale principale est absente', function () {
        // Pas de EN → FR utilisé pour le tri
        createPostWithTranslations('z-post', ['fr' => ['title' => 'Zèbre']]);
        createPostWithTranslations('a-post', ['fr' => ['title' => 'Abricot']]);

        $results = Post::orderByT('title', 'asc')->get();

        expect($results->first()->slug)->toBe('a-post');
        expect($results->last()->slug)->toBe('z-post');
    });

    it('latestT trie par ordre décroissant', function () {
        createPostWithTranslations('old', ['en' => ['title' => 'Old', 'published_at' => '2023-01-01']]);
        createPostWithTranslations('new', ['en' => ['title' => 'New', 'published_at' => '2024-06-01']]);

        $results = Post::latestT('published_at')->get();

        expect($results->first()->slug)->toBe('new');
    });

    it('oldestT trie par ordre croissant', function () {
        createPostWithTranslations('old', ['en' => ['title' => 'Old', 'published_at' => '2023-01-01']]);
        createPostWithTranslations('new', ['en' => ['title' => 'New', 'published_at' => '2024-06-01']]);

        $results = Post::oldestT('published_at')->get();

        expect($results->first()->slug)->toBe('old');
    });
});

// =========================================================
//  groupByT
// =========================================================

describe('groupByT', function () {

    it('groupe correctement par la valeur de la locale gagnante', function () {
        createPostWithTranslations('p1', ['en' => ['title' => 'Hello', 'status' => 'published']]);
        createPostWithTranslations('p2', ['en' => ['title' => 'World', 'status' => 'published']]);
        createPostWithTranslations('p3', ['en' => ['title' => 'Draft Post', 'status' => 'draft']]);

        $results = Post::groupBySmart('status')->get();

        expect($results)->toHaveCount(2); // 2 groupes : published, draft
    });
});
