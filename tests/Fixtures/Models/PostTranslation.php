<?php

namespace DbTranslatable\Tests\Fixtures\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PostTranslation extends Model
{
    // use SoftDeletes;

    public $timestamps = true;

    protected $fillable = [
        'locale',
        'title',
        'content',
        'nb',
        'status',
        'published_at',
    ];
}
