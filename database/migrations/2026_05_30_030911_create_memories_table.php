<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('memories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('creator_id')->constrained('users')->cascadeOnDelete();

            // photo, voice_note, co_created, location, text
            $table->enum('type', ['photo', 'voice_note', 'co_created', 'location', 'text']);

            $table->text('caption')->nullable();
            $table->string('content_url')->nullable();

            // orbit = all connections, selected = specific friends only
            $table->enum('visibility', ['orbit', 'selected'])->default('orbit');

            // JSON array of user UUIDs if visibility = selected
            $table->json('visible_to')->nullable();

            // For location type memories
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('location_name')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['creator_id', 'created_at']);
            $table->index('visibility');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('memories');
    }
};
