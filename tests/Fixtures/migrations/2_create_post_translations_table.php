<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('post_translations', function (Blueprint $table) {
            $table->id();

            // Clé étrangère vers la table principale (nullable)
            $table->foreignId('post_id')
                ->nullable() // Ajout de la nullabilité
                ->constrained('posts')
                ->onUpdate('cascade')
                ->onDelete('cascade');

            $table->string('locale', 5);
            $table->string('title')->nullable();
            $table->integer('nb')->nullable();
            $table->text('content')->nullable();

            $table->string('status')->nullable();
            $table->date('published_at')->nullable();

            $table->timestamps();

            $table->softDeletes();

            // Garde l'unicité du couple, mais attention au comportement des NULLs en SQL
            // $table->unique(['post_id', 'locale']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_translations');
    }
};
