<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('icon')->nullable();
            $table->string('image_path')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->unsignedInteger('price');
            $table->unsignedSmallInteger('slot_count')->default(1); // base session length in studio slots
            $table->unsignedSmallInteger('max_extra_slots')->default(3);
            $table->unsignedInteger('extra_slot_price')->default(0);
            $table->unsignedSmallInteger('included_people')->default(1);
            $table->unsignedSmallInteger('included_prints')->default(0);
            $table->unsignedSmallInteger('included_mua')->default(0); // number of people with make-up included
            $table->json('facilities')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('addons', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique(); // extra_person, print, mua, costume
            $table->string('name');
            $table->string('description')->nullable();
            $table->string('unit_label')->default('item');
            $table->unsignedInteger('price');
            $table->unsignedSmallInteger('minutes_per_unit')->default(0);
            $table->boolean('blocks_studio')->default(false); // true: its minutes are added to the studio session
            $table->unsignedSmallInteger('max_quantity')->default(10);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('addons');
        Schema::dropIfExists('packages');
        Schema::dropIfExists('services');
    }
};
