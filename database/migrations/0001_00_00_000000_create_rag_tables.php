<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('conversations')) {
            Schema::create('conversations', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->string('title')->nullable();
                $table->string('channel', 30)->default('text');
                $table->string('status', 30)->default('active');
                $table->jsonb('context')->nullable();
                $table->timestampTz('last_message_at')->nullable();
                $table->timestampsTz();
                $table->softDeletesTz();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('conversations');
    }
};
