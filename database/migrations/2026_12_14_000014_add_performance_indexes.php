<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->index(['school_id', 'status', 'due_date'], 'invoices_school_status_due_idx');
            $table->index(['student_id', 'period'], 'invoices_student_period_idx');
        });
        Schema::table('payments', function (Blueprint $table) {
            $table->index(['school_id', 'status', 'paid_at'], 'payments_school_status_paid_idx');
        });
        Schema::table('attendances', function (Blueprint $table) {
            $table->index(['class_id', 'date'], 'attendances_class_date_idx');
            $table->index(['school_id', 'date'], 'attendances_school_date_idx');
        });
        Schema::table('grades', function (Blueprint $table) {
            $table->index(['student_id', 'semester'], 'grades_student_semester_idx');
            $table->index(['school_id', 'semester'], 'grades_school_semester_idx');
        });
        Schema::table('notification_logs', function (Blueprint $table) {
            $table->index(['related_type', 'related_id', 'created_at'], 'notif_related_created_idx');
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropIndex('invoices_school_status_due_idx');
            $table->dropIndex('invoices_student_period_idx');
        });
        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex('payments_school_status_paid_idx');
        });
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropIndex('attendances_class_date_idx');
            $table->dropIndex('attendances_school_date_idx');
        });
        Schema::table('grades', function (Blueprint $table) {
            $table->dropIndex('grades_student_semester_idx');
            $table->dropIndex('grades_school_semester_idx');
        });
        Schema::table('notification_logs', function (Blueprint $table) {
            $table->dropIndex('notif_related_created_idx');
        });
    }
};
