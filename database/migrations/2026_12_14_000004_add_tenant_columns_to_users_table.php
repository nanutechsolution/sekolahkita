<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('foundation_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->foreignId('school_id')->nullable()->after('foundation_id')->constrained()->nullOnDelete();
            $table->string('role')->default('student')->index();
            $table->text('two_factor_secret')->nullable();
            $table->timestamp('two_factor_confirmed_at')->nullable();
            $table->text('recovery_codes')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('foundation_id');
            $table->dropConstrainedForeignId('school_id');
            $table->dropColumn(['role', 'two_factor_secret', 'two_factor_confirmed_at', 'recovery_codes']);
        });
    }
};
