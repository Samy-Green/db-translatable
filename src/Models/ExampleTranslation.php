<?php

namespace DbTranslatable\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExampleTranslation extends Model
{
  // use SoftDeletes;

  public $timestamps = false;

  protected $fillable = [
    'title',
    'content',
    'slug_translated',
  ];
}
