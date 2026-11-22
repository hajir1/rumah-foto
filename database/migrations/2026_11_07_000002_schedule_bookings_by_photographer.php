<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bookings are now scheduled on a photographer instead of a studio variant:
 * a photographer cannot be in two sessions at once, indoor or outdoor.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->foreignId('studio_id')->nullable()->change();
            $table->foreignId('photographer_id')->nullable()->after('package_id')->constrained();
            $table->foreignId('theme_id')->nullable()->after('photographer_id')->constrained();
            $table->string('location_type', 10)->default('indoor')->after('theme_id');
            $table->string('location_address')->nullable()->after('location_type');
            $table->unsignedInteger('dp_amount')->default(0)->after('total_price');
            $table->unsignedInteger('paid_amount')->default(0)->after('dp_amount');
            $table->timestamp('dp_paid_at')->nullable()->after('paid_amount');
            $table->timestamp('fully_paid_at')->nullable()->after('dp_paid_at');
        });

        // MySQL uses the old unique index for the studio_id foreign key, so the
        // foreign key needs its own index before that unique index can go.
        Schema::table('booking_slots', function (Blueprint $table) {
            $table->index('studio_id');
        });

        Schema::table('booking_slots', function (Blueprint $table) {
            $table->dropUnique(['studio_id', 'slot_date', 'start_time']);
        });

        Schema::table('booking_slots', function (Blueprint $table) {
            $table->foreignId('studio_id')->nullable()->change();
            $table->foreignId('photographer_id')->after('booking_id')->constrained();
            // The database itself refuses a second booking for the same photographer slot.
            $table->unique(['photographer_id', 'slot_date', 'start_time']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('type', 10); // dp, balance
            $table->string('method', 20); // midtrans, cash, transfer, qris, edc
            $table->unsignedInteger('amount');
            $table->string('status', 20)->default('pending')->index(); // pending, paid, failed, expired
            $table->string('gateway_ref')->nullable()->unique(); // Midtrans order_id
            $table->string('gateway_transaction_id')->nullable();
            $table->string('snap_token')->nullable();
            $table->json('payload')->nullable(); // last gateway notification
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('note')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');

        Schema::table('booking_slots', function (Blueprint $table) {
            $table->dropForeign(['photographer_id']);
            $table->dropUnique(['photographer_id', 'slot_date', 'start_time']);
            $table->dropColumn('photographer_id');
            $table->unique(['studio_id', 'slot_date', 'start_time']);
        });

        Schema::table('booking_slots', function (Blueprint $table) {
            $table->dropIndex(['studio_id']);
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('photographer_id');
            $table->dropConstrainedForeignId('theme_id');
            $table->dropColumn(['location_type', 'location_address', 'dp_amount', 'paid_amount', 'dp_paid_at', 'fully_paid_at']);
        });
    }
};
