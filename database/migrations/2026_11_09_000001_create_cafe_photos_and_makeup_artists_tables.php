<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The cafe (Piyee) is presented with photos only, so the priced menu list is
 * replaced by a photo table. Makeup artists get their own table so the quiz
 * can link to their social media.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cafe_photos', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('category', 30); // cafe, suasana, menu
            $table->string('image_path');
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_published')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::dropIfExists('cafe_menu_items');

        Schema::create('makeup_artists', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('instagram', 60); // handle without @
            $table->string('specialty')->nullable();
            $table->string('photo_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('makeup_artists');
        Schema::dropIfExists('cafe_photos');

        Schema::create('cafe_menu_items', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('category', 30);
            $table->unsignedInteger('price');
            $table->string('image_path')->nullable();
            $table->string('description')->nullable();
            $table->boolean('is_available')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }
};
