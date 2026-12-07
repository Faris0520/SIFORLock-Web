<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('doors', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 50)->unique();
            $table->string('location', 150)->nullable();
            $table->unsignedTinyInteger('unlock_seconds')->default(5);
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_sync_at')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('cards', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 14)->unique();
            $table->string('holder_name', 100)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('door_access', function (Blueprint $table) {
            $table->foreignId('door_id')->constrained()->cascadeOnDelete();
            $table->foreignId('card_id')->constrained()->cascadeOnDelete();
            $table->primary(['door_id', 'card_id']);
        });

        Schema::create('access_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('door_id')->constrained();
            $table->string('card_uid', 14);
            $table->boolean('granted');
            $table->string('reason', 30)->nullable();
            $table->timestamp('accessed_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('access_logs');
        Schema::dropIfExists('door_access');
        Schema::dropIfExists('cards');
        Schema::dropIfExists('doors');
    }
};
