<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dental_appointment_procedure', function (Blueprint $table) {
            $table->unsignedTinyInteger('tooth_number')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('dental_appointment_procedure', function (Blueprint $table) {
            $table->unsignedTinyInteger('tooth_number')->nullable(false)->change();
        });
    }
};
