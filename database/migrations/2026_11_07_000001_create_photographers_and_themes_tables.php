<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('photographers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('title')->nullable(); // e.g. "Senior Photographer"
            $table->text('bio')->nullable();
            $table->string('photo_path')->nullable();
            $table->unsignedInteger('session_fee')->default(0); // added on top of the package price
            $table->json('portfolio')->nullable(); // list of image paths
            $table->json('service_slugs')->nullable(); // services this photographer takes; empty = all
            $table->unsignedTinyInteger('experience_years')->default(0);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('photographer_time_off', function (Blueprint $table) {
            $table->id();
            $table->foreignId('photographer_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->string('reason')->nullable();
            $table->timestamps();
            $table->unique(['photographer_id', 'date']);
        });

        Schema::create('themes', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique(); // classic, natural, fantasy, minimal: the recommender's style feature
            $table->string('name');
            $table->string('tagline')->nullable();
            $table->text('description')->nullable();
            $table->json('images')->nullable(); // slider images
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::table('services', function (Blueprint $table) {
            $table->string('location_type', 10)->default('indoor')->after('image_path'); // indoor, outdoor, both
            $table->unsignedInteger('outdoor_fee')->default(0)->after('location_type'); // transport for outdoor shoots
        });
    }

    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn(['location_type', 'outdoor_fee']);
        });
        Schema::dropIfExists('themes');
        Schema::dropIfExists('photographer_time_off');
        Schema::dropIfExists('photographers');
    }
};
