<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Who is tagged or co-created a memory
        Schema::create('memory_participants', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('memory_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_co_creator')->default(false);
            $table->timestamp('joined_at')->useCurrent();

            $table->unique(['memory_id', 'user_id']);
        });

        // Every action that affects gravity score
        Schema::create('interactions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('actor_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('target_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('memory_id')->nullable()->constrained()->nullOnDelete();

            $table->enum('type', [
                'dm_sent',
                'memory_shared',
                'reaction',
                'co_created',
                'profile_visit',
                'node_clicked',
            ]);

            // How much this interaction changed gravity score
            $table->float('gravity_delta')->default(0);

            $table->timestamps();

            $table->index(['actor_id', 'target_user_id', 'created_at']);
            $table->index('created_at');
        });

        // Direct messages — node to node private communication
        Schema::create('direct_messages', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('sender_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('recipient_id')->constrained('users')->cascadeOnDelete();
            $table->text('content');
            $table->string('attachment_url')->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->timestamp('sent_at')->useCurrent();
            $table->softDeletes();

            $table->index(['sender_id', 'recipient_id', 'sent_at']);
            $table->index(['recipient_id', 'is_read']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('direct_messages');
        Schema::dropIfExists('interactions');
        Schema::dropIfExists('memory_participants');
    }
};
