<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medical_requests', function (Blueprint $table) {
            $table->index(['medical_center_id', 'status', 'payment_status', 'created_at'], 'idx_mr_center_status_pay_created');
            $table->index(['citizen_id', 'medical_center_id', 'created_at'], 'idx_mr_citizen_center_created');
            $table->index(['doctor_action_by', 'doctor_action_at'], 'idx_mr_doctor_action');
        });

        Schema::table('challans', function (Blueprint $table) {
            $table->index(['officer_id', 'created_at'], 'idx_challan_officer_created');
            $table->index(['dumping_point_id', 'released_at'], 'idx_challan_dumping_released');
            $table->index(['violator_cnic', 'payment_status'], 'idx_challan_cnic_pay');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->index(['status', 'paid_at'], 'idx_payment_status_paid');
            $table->index(['medical_request_id', 'status'], 'idx_payment_mr_status');
            $table->index(['challan_id', 'status'], 'idx_payment_challan_status');
        });
    }

    public function down(): void
    {
        Schema::table('medical_requests', function (Blueprint $table) {
            $table->dropIndex('idx_mr_center_status_pay_created');
            $table->dropIndex('idx_mr_citizen_center_created');
            $table->dropIndex('idx_mr_doctor_action');
        });

        Schema::table('challans', function (Blueprint $table) {
            $table->dropIndex('idx_challan_officer_created');
            $table->dropIndex('idx_challan_dumping_released');
            $table->dropIndex('idx_challan_cnic_pay');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex('idx_payment_status_paid');
            $table->dropIndex('idx_payment_mr_status');
            $table->dropIndex('idx_payment_challan_status');
        });
    }
};
