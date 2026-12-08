<?php

namespace DbTranslatable\Tests\Fixtures\Models;

use Illuminate\Database\Eloquent\Model;

class ProductTranslation extends Model
{
    public $timestamps = false;

    // "locale" volontairement absent : le package ne doit pas en dépendre
    protected $fillable = ['name', 'date', 'key'];
}
