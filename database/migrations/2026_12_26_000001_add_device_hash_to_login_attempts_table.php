<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('login_attempts') || Schema::hasColumn('login_attempts', 'device_hash')) {
            return;
        }

        Schema::table('login_attempts', function (Blueprint $table) {
            // SHA-256 of the browser's device cookie (SuspiciousLoginService); null when detection is off
            $table->char('device_hash', 64)->nullable()->after('user_agent');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('login_attempts', 'device_hash')) {
            Schema::table('login_attempts', function (Blueprint $table) {
                $table->dropColumn('device_hash');
            });
        }
    }
};
