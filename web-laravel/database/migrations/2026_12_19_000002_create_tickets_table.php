<?php

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_code', 32)->unique();
            $table->char('idempotency_key', 36)->unique();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->string('category', 30)->index();
            $table->string('subject', 150);
            $table->text('message');
            $table->string('status', 20)->default(TicketStatus::PENDING_AI->value)->index();
            $table->string('priority', 20)->default(TicketPriority::LOW->value)->index();
            $table->unsignedTinyInteger('priority_rank')->default(TicketPriority::LOW->rank());
            $table->string('sentiment', 20)->nullable()->index();
            $table->decimal('negative_probability', 5, 4)->nullable();
            $table->boolean('is_manually_overridden')->default(false);
            $table->boolean('needs_ai_recheck')->default(false)->index();
            $table->unsignedInteger('lock_version')->default(1);
            $table->timestamp('analyzed_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['priority_rank', 'created_at'], 'idx_tickets_queue_order');
            $table->index(['status', 'priority_rank'], 'idx_tickets_status_priority');
            $table->index(['user_id', 'created_at'], 'idx_tickets_user_created');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
