<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_analyses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('tickets')->cascadeOnDelete();
            $table->string('source', 25);
            $table->string('sentiment', 20);
            $table->decimal('negative_probability', 5, 4);
            $table->string('assigned_priority', 20);
            $table->json('urgency_keywords');
            $table->string('model_version', 64);
            $table->unsignedInteger('latency_ms')->default(0);
            $table->string('notes', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['ticket_id', 'id'], 'idx_analyses_ticket_latest');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_analyses');
    }
};
