<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('asset_unit_handovers', function (Blueprint $table) {
            $table->id();
            $table->string('document_number')->unique();
            $table->date('handover_date');
            $table->foreignId('from_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('from_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->string('from_name');
            $table->string('from_position')->nullable();
            $table->foreignId('to_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->string('to_name');
            $table->string('to_position')->nullable();
            $table->foreignId('to_department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->foreignId('to_person_in_charge_id')->nullable()->constrained('persons_in_charge')->nullOnDelete();
            $table->foreignId('headmaster_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->string('headmaster_name')->nullable();
            $table->string('headmaster_position')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('asset_unit_handover_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_unit_handover_id')->constrained('asset_unit_handovers')->cascadeOnDelete();
            $table->foreignId('asset_id')->constrained('assets')->cascadeOnDelete();
            $table->integer('quantity')->default(1);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('asset_unit_handover_items');
        Schema::dropIfExists('asset_unit_handovers');
    }
};
