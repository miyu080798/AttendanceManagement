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
        Schema::create('stamp_correction_request_breaks', function (Blueprint $table) {
            $table->id();
            $requestForeignKey = $table->foreignId('stamp_correction_request_id')
                ->constrained('stamp_correction_requests', 'id', 'scr_breaks_request_fk');

            $breakForeignKey = $table->foreignId('break_id')
                ->nullable()
                ->constrained('breaks');

            if (Schema::getConnection()->getDriverName() === 'sqlite') {
                $requestForeignKey->cascadeOnDelete();
                $breakForeignKey->cascadeOnDelete();
            }
            $table->time('requested_break_start');
            $table->time('requested_break_end')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stamp_correction_request_breaks');
    }
};
