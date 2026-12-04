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
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('breaks', function (Blueprint $table) {
            $table->dropForeign(['attendance_id']);

            $table->foreign('attendance_id')
                ->references('id')
                ->on('attendances')
                ->cascadeOnDelete();
        });

        Schema::table('stamp_correction_requests', function (Blueprint $table) {
            $table->dropForeign(['attendance_id']);

            $table->foreign('attendance_id')
                ->references('id')
                ->on('attendances')
                ->cascadeOnDelete();
        });

        Schema::table('stamp_correction_request_breaks', function (Blueprint $table) {
            $table->dropForeign('scr_breaks_request_fk');
            $table->dropForeign(['break_id']);

            $table->foreign('stamp_correction_request_id', 'scr_breaks_request_fk')
                ->references('id')
                ->on('stamp_correction_requests')
                ->cascadeOnDelete();

            $table->foreign('break_id')
                ->references('id')
                ->on('breaks')
                ->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('stamp_correction_request_breaks', function (Blueprint $table) {
            $table->dropForeign('scr_breaks_request_fk');
            $table->dropForeign(['break_id']);

            $table->foreign('stamp_correction_request_id', 'scr_breaks_request_fk')
                ->references('id')
                ->on('stamp_correction_requests');

            $table->foreign('break_id')
                ->references('id')
                ->on('breaks');
        });

        Schema::table('stamp_correction_requests', function (Blueprint $table) {
            $table->dropForeign(['attendance_id']);

            $table->foreign('attendance_id')
                ->references('id')
                ->on('attendances');
        });

        Schema::table('breaks', function (Blueprint $table) {
            $table->dropForeign(['attendance_id']);

            $table->foreign('attendance_id')
                ->references('id')
                ->on('attendances');
        });
    }
};