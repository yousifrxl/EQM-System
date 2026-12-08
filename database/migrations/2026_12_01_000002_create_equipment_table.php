<?php

use App\Enums\EquipmentStatus;
use App\Enums\Level;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipment', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained()->restrictOnDelete();
            $table->string('asset_code', 60)->unique();
            $table->string('name', 150)->index();
            $table->string('model', 120)->nullable();
            // Optional, but unique when supplied: MySQL allows many NULLs in a unique index.
            $table->string('serial_number', 120)->nullable()->unique();
            $table->string('manufacturer', 120)->nullable();
            $table->string('location', 200)->nullable();
            $table->enum('importance', Level::values())->index();
            $table->enum('status', EquipmentStatus::values())->default(EquipmentStatus::Operational->value)->index();
            $table->date('purchase_date')->nullable();
            $table->date('warranty_expiry')->nullable();
            $table->string('photo_path', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment');
    }
};
