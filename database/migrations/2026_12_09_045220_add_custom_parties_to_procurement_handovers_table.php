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
        Schema::table('procurement_handovers', function (Blueprint $table) {
            $table->string('from_position')->nullable()->after('from_name');
            $table->foreignId('from_employee_id')->nullable()->after('from_user_id')->constrained('employees')->nullOnDelete();
            $table->string('to_position')->nullable()->after('to_name');
            $table->foreignId('to_employee_id')->nullable()->after('to_user_id')->constrained('employees')->nullOnDelete();
            $table->foreignId('headmaster_employee_id')->nullable()->after('to_person_in_charge_id')->constrained('employees')->nullOnDelete();
            $table->string('headmaster_name')->nullable()->after('headmaster_employee_id');
            $table->string('headmaster_position')->nullable()->after('headmaster_name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('procurement_handovers', function (Blueprint $table) {
            $table->dropForeign(['from_employee_id']);
            $table->dropForeign(['to_employee_id']);
            $table->dropForeign(['headmaster_employee_id']);
            $table->dropColumn([
                'from_position',
                'from_employee_id',
                'to_position',
                'to_employee_id',
                'headmaster_employee_id',
                'headmaster_name',
                'headmaster_position',
            ]);
        });
    }
};
