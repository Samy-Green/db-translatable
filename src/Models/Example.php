<?php

namespace DbTranslatable\Models;

use DbTranslatable\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Example extends Model
{
  use HasTranslations, SoftDeletes;

  /**
   * Les attributs qui peuvent être traduits.
   * Ces champs doivent exister dans la table 'post_translations'.
   */
  protected array $translatable = [
    'title',
    'content',
    'slug_translated',
  ];

  /**
   * OPTIONNEL : Définit explicitement le modèle de traduction.
   * Par défaut : NomDuModele + 'Translation' (ex: PostTranslation).
   */
  protected string $translationModel = ExampleTranslation::class;

  /**
   * OPTIONNEL : Liste des colonnes à ignorer lors de l'ACCÈS (getAttribute).
   * Ces colonnes seront toujours lues sur la table parente 'posts'.
   * Elles s'ajoutent à celles définies dans 'db-translatable.eloquent.skipped_getters'.
   */
  protected array $skippedGetters = [
    'internal_reference',
  ];

  /**
   * OPTIONNEL : Liste des colonnes à ignorer lors de la MODIFICATION (setAttribute).
   * Elles s'ajoutent à celles définies dans 'db-translatable.eloquent.skipped_setters'.
   * Utile si vous voulez que 'slug' soit géré par le modèle parent uniquement.
   */
  protected array $skippedSetters = [
    'slug',
    'user_id',
  ];

  /**
   * Attributs de base du modèle (table 'posts').
   */
  protected $fillable = [
    'slug',
    'user_id',
    'internal_reference',
    'is_published',
  ];
}
