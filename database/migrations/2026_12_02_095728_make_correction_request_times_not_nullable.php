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
        Schema::table('stamp_correction_requests', function (Blueprint $table) {
            $table->time('requested_clock_out')
                ->nullable(false)
                ->change();
        });

        Schema::table('stamp_correction_request_breaks', function (Blueprint $table) {
            $table->time('requested_break_end')
                ->nullable(false)
                ->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('stamp_correction_request_breaks', function (Blueprint $table) {
            $table->time('requested_break_end')
                ->nullable()
                ->change();
        });

        Schema::table('stamp_correction_requests', function (Blueprint $table) {
            $table->time('requested_clock_out')
                ->nullable()
                ->change();
        });
    }
};