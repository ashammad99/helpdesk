<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->string('subject', 200);
            $table->text('description');

            // Enum values (App\Enums\TicketStatus, TicketPriority, TicketSource) stored as strings.
            $table->string('status', 20)->default('new')->index();
            $table->string('priority', 20)->index();
            $table->string('source', 20)->default('web');

            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            // Users are deactivated, never deleted, so a requester can't disappear from under a ticket.
            $table->foreignId('requester_id')->index()->constrained('users')->restrictOnDelete();
            $table->foreignId('assignee_id')->nullable()->index()->constrained('users')->nullOnDelete();

            // Reserved for Phase 2 (asset inventory, major-incident grouping); no foreign keys yet.
            $table->unsignedBigInteger('asset_id')->nullable()->index();
            $table->unsignedBigInteger('incident_id')->nullable()->index();

            $table->timestamp('first_response_at')->nullable();
            $table->timestamp('sla_due_at')->nullable()->index();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // The agent queue filters by status and assignee together ("my open tickets", "unassigned").
            $table->index(['status', 'assignee_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
