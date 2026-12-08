<?php

use App\Enums\ScheduleStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('preventive_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_id')->constrained('equipment')->restrictOnDelete();
            $table->foreignId('assigned_technician_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('title', 160);
            $table->unsignedInteger('interval_days');
            $table->date('last_done_date')->nullable();
            $table->date('next_due_date');
            $table->enum('status', ScheduleStatus::values())->default(ScheduleStatus::Scheduled->value);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'next_due_date']);
        });

        Schema::create('preventive_maintenance_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schedule_id')->constrained('preventive_schedules')->restrictOnDelete();
            $table->foreignId('technician_id')->constrained('users')->restrictOnDelete();
            $table->dateTime('completed_at');
            $table->text('work_performed')->nullable();
            $table->text('test_result')->nullable();
            $table->date('next_due_date');
        });

        DB::statement('ALTER TABLE preventive_schedules ADD CONSTRAINT chk_schedule_interval CHECK (interval_days > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('preventive_maintenance_logs');
        Schema::dropIfExists('preventive_schedules');
    }
};
