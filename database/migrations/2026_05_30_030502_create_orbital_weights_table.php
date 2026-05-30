<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orbital_weights', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('target_user_id')->constrained('users')->cascadeOnDelete();

            // Core gravity score: 0.0 (drifted far) to 1.0 (inner orbit)
            $table->float('gravity_score')->default(0.5);

            // Raw interaction counts
            $table->unsignedInteger('interaction_count')->default(0);
            $table->unsignedInteger('direct_message_count')->default(0);
            $table->unsignedInteger('memory_shared_count')->default(0);
            $table->unsignedInteger('reaction_count')->default(0);
            $table->unsignedInteger('co_created_count')->default(0);

            $table->timestamp('last_interaction_at')->nullable();
            $table->timestamp('recalculated_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'target_user_id']);
            $table->index(['user_id', 'gravity_score']);
            $table->index('last_interaction_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orbital_weights');
    }
};
