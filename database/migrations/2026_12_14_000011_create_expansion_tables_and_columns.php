<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Users: active flag (deactivated accounts cannot log in)
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('role')->index();
        });

        // Payments: compensating refund rows point back to the original payment
        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('refund_of_id')->nullable()->after('subscription_id')->constrained('payments')->nullOnDelete();
        });

        // Grades: optional knowledge/skill scores (K13-style split)
        Schema::table('grades', function (Blueprint $table) {
            $table->decimal('knowledge_score', 5, 2)->nullable()->after('score');
            $table->decimal('skill_score', 5, 2)->nullable()->after('score');
        });

        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('foundation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('body');
            $table->string('audience')->default('all'); // all|parent|student
            $table->timestamp('published_at');
            $table->timestamp('expires_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('student_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('foundation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('category')->default('lainnya'); // foto|dokumen_pendukung|lainnya
            $table->string('disk')->default('local');
            $table->string('path');
            $table->string('mime')->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_documents');
        Schema::dropIfExists('announcements');
        Schema::table('grades', function (Blueprint $table) {
            $table->dropColumn(['knowledge_score', 'skill_score']);
        });
        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('refund_of_id');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });
    }
};
