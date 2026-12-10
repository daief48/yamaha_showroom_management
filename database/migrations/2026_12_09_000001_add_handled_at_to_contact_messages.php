<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('contact_messages', 'handled_at')) {
            Schema::table('contact_messages', function (Blueprint $table) {
                $table->timestamp('handled_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('contact_messages', 'handled_at')) {
            Schema::table('contact_messages', function (Blueprint $table) {
                $table->dropColumn('handled_at');
            });
        }
    }
};
