<?php

use App\Enums\TaskStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maintenance_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_id')->constrained('maintenance_requests')->restrictOnDelete();
            $table->foreignId('technician_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('assigned_by')->constrained('users')->restrictOnDelete();
            $table->dateTime('assigned_at');
            $table->date('target_completion_date')->nullable();
            $table->text('instructions')->nullable();
            $table->dateTime('started_at')->nullable();
            $table->dateTime('ended_at')->nullable();
            $table->text('diagnosis')->nullable();
            $table->text('work_performed')->nullable();
            $table->text('test_result')->nullable();
            $table->decimal('labor_cost', 10, 2)->default(0);
            $table->enum('status', TaskStatus::values())->default(TaskStatus::Assigned->value);
            $table->timestamps();

            $table->index(['technician_id', 'status']);
            $table->index(['status', 'ended_at', 'started_at']); // repair time
        });

        Schema::create('spare_parts', function (Blueprint $table) {
            $table->id();
            $table->string('part_number', 80)->unique();
            $table->string('name', 150)->index();
            $table->unsignedInteger('quantity_in_stock')->default(0);
            $table->unsignedInteger('reorder_level')->default(0);
            $table->decimal('unit_cost', 10, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('part_usage', function (Blueprint $table) {
            $table->foreignId('task_id')->constrained('maintenance_tasks')->restrictOnDelete();
            $table->foreignId('spare_part_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity_used');
            $table->decimal('cost_at_use', 10, 2); // unit cost on the day of use
            $table->dateTime('used_at')->index();

            $table->primary(['task_id', 'spare_part_id']);
        });

        DB::statement('ALTER TABLE maintenance_tasks ADD CONSTRAINT chk_task_labor_cost CHECK (labor_cost >= 0)');
        DB::statement('ALTER TABLE spare_parts ADD CONSTRAINT chk_part_stock CHECK (quantity_in_stock >= 0 AND reorder_level >= 0 AND unit_cost >= 0)');
        DB::statement('ALTER TABLE part_usage ADD CONSTRAINT chk_usage_quantity CHECK (quantity_used > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('part_usage');
        Schema::dropIfExists('spare_parts');
        Schema::dropIfExists('maintenance_tasks');
    }
};
