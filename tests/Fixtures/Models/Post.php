<?php

namespace DbTranslatable\Tests\Fixtures\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use DbTranslatable\Concerns\HasTranslations;

class Post extends Model
{
    use HasTranslations;
    use SoftDeletes;

    protected $fillable = [
        'slug',
        'order',
        'title',
        'content',
        'nb',
        'status',
        'price',
        'published_at',
    ];

    public $translatable = [
        'title',
        'content',
        'nb',
        'status',
        'published_at',
    ];
}
