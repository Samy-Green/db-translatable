<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Clé primaire textuelle non nommée "id"
        Schema::create('products', function (Blueprint $table) {
            $table->string('code')->primary();
            $table->integer('stock')->default(0);
            $table->timestamps();
        });

        Schema::create('product_translations', function (Blueprint $table) {
            $table->id();
            $table->string('product_ref');
            $table->string('locale', 10);
            $table->string('name')->nullable();
            // Noms de colonnes qui sont aussi des fonctions PHP
            $table->string('date')->nullable();
            $table->string('key')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_translations');
        Schema::dropIfExists('products');
    }
};
