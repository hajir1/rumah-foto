<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone', 30);
            $table->string('email');
            $table->string('google_id')->nullable()->unique();
            $table->timestamps();
            $table->index('email');
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->foreignId('customer_id')->constrained();
            $table->foreignId('studio_id')->constrained();
            $table->foreignId('package_id')->constrained();
            $table->unsignedBigInteger('background_id')->nullable();
            $table->unsignedBigInteger('voucher_id')->nullable();
            $table->date('booking_date')->index();
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedSmallInteger('session_minutes');
            $table->unsignedSmallInteger('people_count');
            $table->unsignedSmallInteger('print_count');
            $table->unsignedInteger('total_price');
            $table->json('price_breakdown');
            $table->string('status', 20)->default('pending_payment')->index();
            $table->timestamp('expires_at')->nullable();
            $table->boolean('consent_social')->default(false);
            $table->text('notes')->nullable();
            $table->json('quiz_answers')->nullable(); // kept to retrain the recommender on real data
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('booking_addons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('addon_id')->constrained();
            $table->unsignedSmallInteger('quantity');
            $table->unsignedInteger('unit_price');
            $table->unsignedInteger('subtotal');
            $table->timestamps();
        });

        Schema::create('booking_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('studio_id')->constrained();
            $table->date('slot_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->timestamps();
            // The database itself refuses a second booking on the same studio slot.
            $table->unique(['studio_id', 'slot_date', 'start_time']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_slots');
        Schema::dropIfExists('booking_addons');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('customers');
    }
};
