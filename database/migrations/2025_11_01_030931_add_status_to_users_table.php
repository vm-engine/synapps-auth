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
            // Status: 0 = Inactive, 1 = Active (default), 2 = Banned
            $table->tinyInteger('status')->default(1)->after('email_verified_at');
            $table->index('status');

            // Track status changes
            $table->timestamp('status_changed_at')->nullable()->after('status');
            $table->foreignId('status_changed_by')->nullable()->after('status_changed_at')->constrained('users')->nullOnDelete();
            $table->text('status_reason')->nullable()->after('status_changed_by');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['status_changed_by']);
            $table->dropIndex(['status']);
            $table->dropColumn(['status', 'status_changed_at', 'status_changed_by', 'status_reason']);
        });
    }
};
