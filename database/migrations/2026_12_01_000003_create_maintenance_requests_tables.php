<?php

use App\Enums\Level;
use App\Enums\RequestStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maintenance_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_no', 30)->unique();
            $table->foreignId('equipment_id')->constrained('equipment')->restrictOnDelete();
            $table->foreignId('reporter_id')->constrained('users')->restrictOnDelete();
            $table->text('description');
            $table->dateTime('reported_at');
            $table->enum('service_impact', Level::values())->nullable();
            $table->enum('priority', Level::values())->nullable();
            $table->enum('status', RequestStatus::values())->default(RequestStatus::Submitted->value);
            $table->dateTime('downtime_start')->nullable();
            $table->dateTime('downtime_end')->nullable();
            $table->dateTime('closed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'reported_at']);
            $table->index(['reported_at', 'status', 'equipment_id']); // reports and dashboard
            $table->index(['downtime_end', 'downtime_start']);
            $table->index(['equipment_id', 'reported_at']);
            $table->index(['reporter_id', 'reported_at']);
        });

        Schema::create('attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_id')->constrained('maintenance_requests')->restrictOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->string('file_path', 500);
            $table->string('file_type', 20);
            $table->dateTime('uploaded_at');
        });

        // Append-only timeline of every status change (FR-17).
        Schema::create('request_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_id')->constrained('maintenance_requests')->restrictOnDelete();
            $table->enum('old_status', RequestStatus::values())->nullable();
            $table->enum('new_status', RequestStatus::values());
            $table->foreignId('changed_by')->constrained('users')->restrictOnDelete();
            $table->dateTime('changed_at');
            $table->string('note', 500)->nullable();

            $table->index(['request_id', 'changed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('request_status_logs');
        Schema::dropIfExists('attachments');
        Schema::dropIfExists('maintenance_requests');
    }
};
