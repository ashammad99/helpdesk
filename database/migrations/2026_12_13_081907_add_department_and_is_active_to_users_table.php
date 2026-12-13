<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Deleting a department must never delete people (or, through them, tickets).
            $table->foreignId('department_id')->nullable()->after('locale')->constrained()->nullOnDelete();
            $table->boolean('is_active')->default(true)->after('department_id')->index();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('department_id');
            $table->dropIndex(['is_active']);
            $table->dropColumn('is_active');
        });
    }
};
