<?php

declare(strict_types=1);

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
            // Two-Factor Authentication fields
            $table->string('two_factor_secret')->nullable()->after('password');
            $table->boolean('two_factor_enabled')->default(false)->after('two_factor_secret');
            $table->timestamp('two_factor_verified_at')->nullable()->after('two_factor_enabled');

            // Account blocking fields
            $table->timestamp('blocked_until')->nullable()->after('remember_token');
            $table->integer('failed_login_attempts')->default(0)->after('blocked_until');
            $table->timestamp('last_failed_login_at')->nullable()->after('failed_login_attempts');

            // Add indexes for performance
            $table->index('blocked_until');
            $table->index('two_factor_enabled');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['blocked_until']);
            $table->dropIndex(['two_factor_enabled']);

            $table->dropColumn([
                'two_factor_secret',
                'two_factor_enabled',
                'two_factor_verified_at',
                'blocked_until',
                'failed_login_attempts',
                'last_failed_login_at',
            ]);
        });
    }
};
