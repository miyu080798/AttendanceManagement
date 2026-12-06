<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::rename('attendances', 'attendance_records');

        Schema::table('attendance_records', function (Blueprint $table) {
            $table->renameColumn('work_date', 'date');
        });

        Schema::table('attendance_records', function (Blueprint $table) {
            $table->renameColumn('remarks', 'comment');
        });
    }

    public function down(): void
    {
        Schema::table('attendance_records', function (Blueprint $table) {
            $table->renameColumn('comment', 'remarks');
        });

        Schema::table('attendance_records', function (Blueprint $table) {
            $table->renameColumn('date', 'work_date');
        });

        Schema::rename('attendance_records', 'attendances');
    }
};