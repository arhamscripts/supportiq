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
            // Filled right after insert from the id (SIQ-000123), hence nullable.
            $table->string('reference', 20)->nullable()->unique();
            $table->foreignId('customer_id')->index()->constrained('users')->cascadeOnDelete();
            $table->foreignId('assigned_to')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->foreignId('category_id')->nullable()->index()->constrained()->nullOnDelete();
            $table->string('subject');
            $table->text('description');
            $table->string('status', 30)->default(TicketStatus::Open->value)->index();
            $table->string('priority', 20)->default(TicketPriority::Medium->value)->index();
            $table->text('ai_summary')->nullable();
            $table->timestamp('first_response_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
