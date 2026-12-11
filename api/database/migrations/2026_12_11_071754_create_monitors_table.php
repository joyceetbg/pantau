<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monitors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('url', 2048);
            $table->string('method', 10)->default('GET');
            $table->unsignedSmallInteger('expected_status')->default(200);
            $table->unsignedSmallInteger('interval_minutes')->default(5);
            $table->unsignedSmallInteger('timeout_seconds')->default(10);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_public')->default(false);
            $table->string('status', 10)->default('pending');
            $table->unsignedSmallInteger('consecutive_failures')->default(0);
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamp('next_check_at')->nullable();
            $table->timestamp('ssl_expires_at')->nullable();
            $table->timestamps();

            $table->index(['is_active', 'next_check_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monitors');
    }
};
