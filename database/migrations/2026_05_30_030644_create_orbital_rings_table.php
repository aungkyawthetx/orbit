<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orbital_rings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('friend_id')->constrained('users')->cascadeOnDelete();

            // 1 = inner (close friends), 2 = middle, 3 = outer (acquaintances)
            $table->unsignedTinyInteger('ring_level')->default(3);

            // Angle in degrees (0-360) for position on the canvas
            $table->float('angle_position')->default(0);

            // Node size multiplier driven by gravity_score (0.6-2.0)
            $table->float('node_scale')->default(1.0);

            $table->timestamp('last_drift_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'friend_id']);
            $table->index(['user_id', 'ring_level']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orbital_rings');
    }
};
