<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teachers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('foundation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('nip')->nullable();
            $table->string('name')->nullable();
            $table->timestamps();
            $table->unique(['school_id', 'nip']);
        });

        Schema::table('classes', function (Blueprint $table) {
            $table->foreignId('homeroom_teacher_id')->nullable()->after('capacity')->constrained('teachers')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('classes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('homeroom_teacher_id');
        });
        Schema::dropIfExists('teachers');
    }
};
