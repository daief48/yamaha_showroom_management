<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// The test-ride feature was removed from the application. This drops its table.
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('test_ride_bookings');
    }

    public function down(): void
    {
        if (! Schema::hasTable('test_ride_bookings')) {
            Schema::create('test_ride_bookings', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('bike_id')->constrained()->cascadeOnDelete();
                $table->string('name');
                $table->string('phone', 32);
                $table->date('preferred_date');
                $table->string('time_slot', 30)->nullable();
                $table->string('status', 20)->default('pending')->index();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }
    }
};
