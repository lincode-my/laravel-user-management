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
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 50)->unique();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('country_code', 8);
            $table->char('country_iso', 2);
            $table->string('phone_number', 15);
            $table->foreignId('role_id')->index()->constrained()->restrictOnDelete();
            $table->string('status')->default('Pending');
            $table->timestamp('last_login_at')->nullable();
            $table->string('theme_preset')->nullable();
            $table->softDeletes();
            $table->unique(['country_code', 'phone_number']);
            $table->dropColumn('name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['country_code', 'phone_number']);
            $table->dropConstrainedForeignId('role_id');
            $table->dropColumn([
                'username',
                'first_name',
                'last_name',
                'country_code',
                'country_iso',
                'phone_number',
                'status',
                'last_login_at',
                'theme_preset',
                'deleted_at',
            ]);
            $table->string('name')->nullable();
        });
    }
};
