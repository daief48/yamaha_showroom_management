<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('reviews', 'admin_reply')) {
            Schema::table('reviews', function (Blueprint $table) {
                $table->text('admin_reply')->nullable();
                $table->timestamp('admin_replied_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('reviews', 'admin_reply')) {
            Schema::table('reviews', function (Blueprint $table) {
                $table->dropColumn(['admin_reply', 'admin_replied_at']);
            });
        }
    }
};
