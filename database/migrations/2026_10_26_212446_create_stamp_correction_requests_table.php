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
        Schema::create('stamp_correction_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $foreignKey = $table->foreignId('attendance_id')
                ->constrained('attendances');

            if (Schema::getConnection()->getDriverName() === 'sqlite') {
                $foreignKey->cascadeOnDelete();
            }
            $table->time('requested_clock_in');
            $table->time('requested_clock_out')->nullable();
            $table->text('remarks');
            $table->string('status')->default('pending');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stamp_correction_requests');
    }
};
