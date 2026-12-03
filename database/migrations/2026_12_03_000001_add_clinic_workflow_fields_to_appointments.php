<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dental_appointments', function (Blueprint $table) {
            $table->string('appointment_code', 50)->nullable()->unique()->after('id');
            $table->string('status', 30)->default('scheduled')->index()->after('scheduled_datetime');
            $table->timestamp('cancelled_at')->nullable()->after('status');
            $table->string('cancellation_reason', 100)->nullable()->after('cancelled_at');
            $table->text('cancellation_comments')->nullable()->after('cancellation_reason');
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete()->after('cancellation_comments');
            $table->timestamp('completed_at')->nullable()->after('cancelled_by');
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete()->after('completed_at');
        });
    }

    public function down(): void
    {
        Schema::table('dental_appointments', function (Blueprint $table) {
            $table->dropForeign(['cancelled_by']);
            $table->dropForeign(['completed_by']);
            $table->dropColumn([
                'appointment_code', 'status', 'cancelled_at', 'cancellation_reason',
                'cancellation_comments', 'cancelled_by', 'completed_at', 'completed_by',
            ]);
        });
    }
};
