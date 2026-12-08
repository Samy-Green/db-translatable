<?php

namespace DbTranslatable\Tests\Fixtures\Models;

use DbTranslatable\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasTranslations;

    protected $primaryKey = 'code';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['code', 'stock', 'name', 'date', 'key'];

    protected array $translatable = ['name', 'date', 'key'];

    protected string $translationForeignKey = 'product_ref';

    protected $hidden = ['key'];
}
