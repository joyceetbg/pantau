<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('monitors', function (Blueprint $table) {
            $table->timestamp('ssl_checked_at')->nullable()->after('ssl_expires_at');
            $table->string('ssl_error')->nullable()->after('ssl_checked_at');
        });
    }

    public function down(): void
    {
        Schema::table('monitors', function (Blueprint $table) {
            $table->dropColumn(['ssl_checked_at', 'ssl_error']);
        });
    }
};
