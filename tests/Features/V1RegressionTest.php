<?php

use DbTranslatable\Exceptions\LocaleNotAllowedException;
use DbTranslatable\Exceptions\MissingTranslationException;
use DbTranslatable\Facades\LocaleResolver as LocaleResolverFacade;
use DbTranslatable\Support\LocaleResolver;
use DbTranslatable\Tests\Fixtures\Models\Post;
use DbTranslatable\Tests\Fixtures\Models\PostTranslation;
use DbTranslatable\Tests\Fixtures\Models\Product;
use DbTranslatable\Tests\Fixtures\Models\ProductTranslation;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

/*
|--------------------------------------------------------------------------
| Régressions corrigées en v1.0.0
|--------------------------------------------------------------------------
*/

beforeEach(function () {
    config([
        'db-translatable.locale.driver' => 'static',
        'db-translatable.cache.store' => 'array',
    ]);

    db_translatable()->setCurrentLocale('fr');
});

function makeProduct(string $code, array $fr, array $en = []): Product
{
    $product = Product::create(['code' => $code] + $fr);

    if ($en !== []) {
        $product->withLocale('en', fn (Product $p) => $p->fill($en));
        $product->save();
    }

    return $product;
}

describe('colonnes dont le nom est une fonction PHP', function () {
    it('filtre une colonne traduite nommée "date" au lieu de l’exécuter', function () {
        makeProduct('A1', ['name' => 'Alpha', 'date' => '2024-01-01']);
        makeProduct('B2', ['name' => 'Beta', 'date' => '2025-06-30']);

        expect(Product::whereT('date', '2025-06-30')->pluck('code')->all())->toBe(['B2'])
            ->and(Product::whereSmart('date', '2024-01-01')->pluck('code')->all())->toBe(['A1'])
            ->and(Product::whereStrictT('key', null)->count())->toBe(2)
            ->and(Product::orderByT('date', 'desc')->pluck('code')->all())->toBe(['B2', 'A1']);
    });
});

describe('clé primaire personnalisée', function () {
    it('utilise la vraie clé primaire (et non "id") dans les sous-requêtes', function () {
        makeProduct('Z9', ['name' => 'Zêta'], ['name' => 'Zeta']);
        makeProduct('A1', ['name' => 'Alpha']);

        expect(Product::whereT('name', 'Zêta')->pluck('code')->all())->toBe(['Z9'])
            ->and(Product::withFallbacks()->forLocale('en')->whereT('name', 'Alpha')->pluck('code')->all())->toBe(['A1'])
            ->and(Product::orderByT('name')->pluck('code')->all())->toBe(['A1', 'Z9'])
            ->and(Product::orderByStrictT('name', 'desc')->pluck('code')->all())->toBe(['Z9', 'A1']);
    });

    it('honore la propriété $translationForeignKey', function () {
        $product = makeProduct('C3', ['name' => 'Gamma']);

        expect(ProductTranslation::first()->product_ref)->toBe('C3')
            ->and(Product::find('C3')->name)->toBe('Gamma')
            ->and($product->getTranslationForeignKey())->toBe('product_ref');
    });

    it('n’exige pas que la colonne de locale soit fillable', function () {
        $product = makeProduct('D4', ['name' => 'Delta'], ['name' => 'Delta EN']);

        expect(ProductTranslation::pluck('locale')->sort()->values()->all())->toBe(['en', 'fr'])
            ->and($product->translation('en')->name)->toBe('Delta EN');
    });
});

describe('sécurité des requêtes brutes', function () {
    it('passe les locales en bindings dans les tris', function () {
        config(['db-translatable.locale.allowed' => null]);
        makeProduct('A1', ['name' => 'Alpha']);

        $evil = "fr' OR 1=1 --";

        expect(Product::forLocale($evil)->orderByStrictT('name')->count())->toBe(1)
            ->and(Product::withFallbacks([$evil])->orderByT('name')->pluck('code')->all())->toBe(['A1']);

        $sql = Product::withFallbacks([$evil])->orderByT('name')->toSql();
        expect($sql)->not->toContain('OR 1=1');
    });

    it('refuse une direction de tri invalide', function () {
        expect(fn () => Post::orderByT('title', 'asc; DROP TABLE posts')->get())
            ->toThrow(InvalidArgumentException::class);

        expect(fn () => Post::orderByStrictT('title', 'desc, (select 1)')->get())
            ->toThrow(InvalidArgumentException::class);
    });
});

describe('performances', function () {
    it('charge les traductions en une seule requête (pas de N+1)', function () {
        config(['db-translatable.eloquent.autoload' => true]);

        foreach (range(1, 5) as $i) {
            Post::create(['slug' => "p{$i}", 'title' => "Titre {$i}"]);
        }

        DB::enableQueryLog();
        $titles = Post::all()->map->title->all();
        $queries = count(DB::getQueryLog());
        DB::disableQueryLog();

        expect($titles)->toHaveCount(5)->and($queries)->toBe(2);
    });

    it('permet de désactiver le chargement automatique pour une requête', function () {
        config(['db-translatable.eloquent.autoload' => true]);
        Post::create(['slug' => 'x', 'title' => 'X']);

        $post = Post::withoutGlobalScope('db-translatable.autoload')->first();

        expect($post->relationLoaded('translations'))->toBeFalse();
    });

    it('ne requête pas les traductions d’un modèle non persisté', function () {
        DB::enableQueryLog();
        $post = new Post(['slug' => 'new']);
        $post->title;
        $post->getAvailableLocales();
        $queries = count(DB::getQueryLog());
        DB::disableQueryLog();

        expect($queries)->toBe(0);
    });

    it('n’effectue aucune requête de traduction si elles n’ont pas été modifiées', function () {
        config(['db-translatable.eloquent.autoload' => false]);
        Post::create(['slug' => 'a', 'title' => 'A']);

        $post = Post::first();
        $post->slug = 'b';

        DB::enableQueryLog();
        $post->save();
        $log = collect(DB::getQueryLog())->pluck('query');
        DB::disableQueryLog();

        expect($log)->toHaveCount(1)
            ->and($log->first())->toContain('update');
    });
});

describe('cache', function () {
    it('ne laisse pas une modification non sauvegardée polluer le cache', function () {
        config(['db-translatable.eloquent.autoload' => false, 'db-translatable.cache.enabled' => true]);
        $post = Post::create(['slug' => 'c', 'title' => 'Original']);

        $first = Post::find($post->id);
        expect($first->title)->toBe('Original');

        $first->title = 'Brouillon jamais sauvegardé';

        expect(Post::find($post->id)->title)->toBe('Original');
    });

    it('utilise une clé de cache qui inclut la table', function () {
        $post = Post::create(['slug' => 'k', 'title' => 'K']);

        $key = app(\DbTranslatable\Support\TranslationCache::class)->key($post);

        expect($key)->toContain(':posts:'.$post->id);
    });
});

describe('duplication', function () {
    it('duplique les traductions sans toucher l’original', function () {
        $original = Post::create(['slug' => 'orig', 'title' => 'Original']);
        $original->withLocale('en', fn ($p) => $p->title = 'Original EN');
        $original->save();

        $copy = $original->replicate();
        $copy->slug = 'copy';
        $copy->title = 'Copie';
        $copy->save();

        expect(PostTranslation::count())->toBe(4)
            ->and(Post::find($original->id)->title)->toBe('Original')
            ->and(Post::find($copy->id)->title)->toBe('Copie')
            ->and(Post::find($copy->id)->translation('en')->title)->toBe('Original EN');
    });
});

describe('sérialisation', function () {
    it('ajoute les attributs traduits à toArray / toJson', function () {
        $product = makeProduct('S1', ['name' => 'Savon', 'key' => 'secret']);

        $array = Product::find('S1')->toArray();

        expect($array['name'])->toBe('Savon')
            ->and($array)->not->toHaveKey('key') // $hidden respecté
            ->and(json_decode($product->toJson(), true)['name'])->toBe('Savon');
    });

    it('peut être désactivée', function () {
        config(['db-translatable.eloquent.serialize_translations' => false]);
        makeProduct('S2', ['name' => 'Savon']);

        expect(Product::find('S2')->toArray())->not->toHaveKey('name');
    });

    it('ne lève pas d’exception en mode strict', function () {
        config(['db-translatable.locale.strict' => true]);
        $post = Post::create(['slug' => 'strict']);

        expect($post->toArray())->toHaveKey('title');
    });
});

describe('scopes', function () {
    it('propage forLocale() dans les sous-requêtes imbriquées', function () {
        makeProduct('A1', ['name' => 'Pomme'], ['name' => 'Apple']);
        makeProduct('B2', ['name' => 'Poire'], ['name' => 'Pear']);

        expect(Product::forLocale('en')->whereAnyT(['name'], 'Apple')->pluck('code')->all())->toBe(['A1'])
            ->and(Product::forLocale('en')->searchAnySmart(['name'], 'Pea')->pluck('code')->all())->toBe(['B2'])
            ->and(Product::forLocale('en')->whereStrictT('name', 'Pear')->pluck('code')->all())->toBe(['B2']);
    });

    it('donne la priorité à la locale passée explicitement sur forLocale()', function () {
        makeProduct('A1', ['name' => 'Pomme'], ['name' => 'Apple']);

        expect(Product::forLocale('en')->whereT('name', 'Pomme', null, 'fr')->count())->toBe(1);
    });

    it('accepte un opérateur suivi d’une valeur nulle', function () {
        Post::create(['slug' => 'a', 'title' => 'A']);
        Post::create(['slug' => 'b', 'content' => 'sans titre']);

        expect(Post::whereT('title', '!=', null)->pluck('slug')->all())->toBe(['a'])
            ->and(Post::whereT('title', '=', null)->pluck('slug')->all())->toBe(['b']);
    });

    it('applique orWhereNotBetweenT sur la traduction gagnante', function () {
        Post::create(['slug' => 'a', 'nb' => 5]);
        Post::create(['slug' => 'b', 'nb' => 50]);

        expect(Post::where('slug', 'zzz')->orWhereNotBetweenT('nb', [1, 10])->pluck('slug')->all())->toBe(['b']);
    });
});

describe('locale', function () {
    it('partage une seule instance entre façade, helper et conteneur', function () {
        expect(db_translatable())->toBe(app(LocaleResolver::class))
            ->and(LocaleResolverFacade::getFacadeRoot())->toBe(app(LocaleResolver::class));
    });

    it('ignore une locale de session non autorisée', function () {
        config([
            'db-translatable.locale.driver' => 'session',
            'db-translatable.locale.allowed' => ['fr', 'en'],
            'db-translatable.locale.default' => 'fr',
        ]);

        Session::put(config('db-translatable.locale.drivers.session.key'), 'xx-hack');

        expect(db_translatable()->current())->toBe('fr');
    });

    it('lève une exception typée pour une locale non autorisée', function () {
        config(['db-translatable.locale.allowed' => ['fr']]);

        expect(fn () => (new Post)->useLocale('de'))->toThrow(LocaleNotAllowedException::class)
            ->and(fn () => (new Post)->useLocale('de'))->toThrow(InvalidArgumentException::class);
    });

    it('lève une exception typée en mode strict', function () {
        config(['db-translatable.locale.strict' => true]);
        $post = Post::create(['slug' => 's']);

        expect(fn () => $post->title)->toThrow(MissingTranslationException::class);
    });

    it('retourne null comme repli principal quand aucun repli n’est configuré', function () {
        config(['db-translatable.locale.fallback' => []]);

        expect(db_translatable()->fallback())->toBeNull();
    });
});

describe('suppression', function () {
    it('garde la relation chargée cohérente après deleteTranslationsExcept', function () {
        $post = Post::create(['slug' => 'd', 'title' => 'FR']);
        $post->withLocale('en', fn ($p) => $p->title = 'EN');
        $post->withLocale('es', fn ($p) => $p->title = 'ES');
        $post->save();

        $post->deleteTranslationsExcept('fr');

        expect($post->getAvailableLocales())->toBe(['fr'])
            ->and(PostTranslation::count())->toBe(1);
    });

    it('signale les traductions modifiées non sauvegardées', function () {
        $post = Post::create(['slug' => 'dirty', 'title' => 'A']);

        expect($post->hasDirtyTranslations())->toBeFalse();

        $post->title = 'B';

        expect($post->hasDirtyTranslations())->toBeTrue();
    });
});

it('vide le cache sans erreur pour un modèle non persisté', function () {
    Cache::spy();

    app(\DbTranslatable\Support\TranslationCache::class)->forget(new Post);

    Cache::shouldNotHaveReceived('store');
});
