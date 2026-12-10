<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('customer_bikes', 'engine_cc')) {
            Schema::table('customer_bikes', function (Blueprint $table) {
                $table->unsignedSmallInteger('engine_cc')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('customer_bikes', 'engine_cc')) {
            Schema::table('customer_bikes', function (Blueprint $table) {
                $table->dropColumn('engine_cc');
            });
        }
    }
};
