<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add department_id to issues
        Schema::table('issues', function (Blueprint $table) {
            $table->foreignId('department_id')->nullable()->after('category_id')->constrained()->nullOnDelete();
            $table->timestamp('assigned_at')->nullable()->after('department_id');
            $table->timestamp('resolved_at')->nullable()->after('assigned_at');
        });

        // Create department_user pivot table
        Schema::create('department_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('role')->default('member'); // admin, manager, member
            $table->timestamps();
            
            $table->unique(['department_id', 'user_id']);
        });

        // Add role to users table
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('user')->after('email'); // user, department_admin, admin
        });
    }

    public function down(): void
    {
        Schema::table('issues', function (Blueprint $table) {
            $table->dropForeign(['department_id']);
            $table->dropColumn(['department_id', 'assigned_at', 'resolved_at']);
        });

        Schema::dropIfExists('department_user');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('role');
        });
    }
};
