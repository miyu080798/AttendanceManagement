<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\AttendanceRecord;
use App\Models\AttendanceBreak;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AttendanceStampTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-17 09:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_staff_can_clock_in(): void
    {
        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        $response = $this->actingAs($staff)->post('/attendance', [
            'action' => 'clock_in',
        ]);

        $response->assertRedirect('/attendance');

        $this->assertDatabaseHas('attendance_records', [
            'user_id' => $staff->id,
            'date' => '2026-11-17',
            'clock_in' => '09:00:00',
        ]);
    }

    public function test_staff_cannot_clock_in_twice(): void
    {
        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        $this->actingAs($staff)->post('/attendance', [
            'action' => 'clock_in',
        ]);

        Carbon::setTestNow('2026-11-17 09:30:00');

        $this->actingAs($staff)->post('/attendance', [
            'action' => 'clock_in',
        ]);

        $this->assertDatabaseCount('attendance_records', 1);

        $this->assertDatabaseHas('attendance_records', [
            'user_id' => $staff->id,
            'clock_in' => '09:00:00',
        ]);
    }

    public function test_staff_can_start_break(): void
    {
        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        $this->actingAs($staff)->post('/attendance', [
            'action' => 'clock_in',
        ]);

        Carbon::setTestNow('2026-11-17 12:00:00');

        $this->actingAs($staff)->post('/attendance', [
            'action' => 'break_in',
        ]);

        $attendance = AttendanceRecord::where('user_id', $staff->id)->firstOrFail();

        $this->assertDatabaseHas('breaks', [
            'attendance_id' => $attendance->id,
            'break_start' => '12:00:00',
            'break_end' => null,
        ]);
    }

    public function test_staff_cannot_start_break_twice(): void
    {
        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        $this->actingAs($staff)->post('/attendance', [
            'action' => 'clock_in',
        ]);

        Carbon::setTestNow('2026-11-17 12:00:00');

        $this->actingAs($staff)->post('/attendance', [
            'action' => 'break_in',
        ]);

        Carbon::setTestNow('2026-11-17 12:10:00');

        $this->actingAs($staff)->post('/attendance', [
            'action' => 'break_in',
        ]);

        $this->assertDatabaseCount('breaks', 1);
    }

    public function test_staff_can_end_break(): void
    {
        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        $this->actingAs($staff)->post('/attendance', [
            'action' => 'clock_in',
        ]);

        Carbon::setTestNow('2026-11-17 12:00:00');

        $this->post('/attendance', [
            'action' => 'break_in',
        ]);

        Carbon::setTestNow('2026-11-17 13:00:00');

        $response = $this->post('/attendance', [
            'action' => 'break_out',
        ]);

        $response->assertRedirect('/attendance');

        $attendance = AttendanceRecord::where('user_id', $staff->id)->firstOrFail();

        $this->assertDatabaseHas('breaks', [
            'attendance_id' => $attendance->id,
            'break_start' => '12:00:00',
            'break_end' => '13:00:00',
        ]);
    }

    public function test_staff_can_take_multiple_breaks(): void
    {
        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        $this->actingAs($staff)->post('/attendance', [
            'action' => 'clock_in',
        ]);

        Carbon::setTestNow('2026-11-17 12:00:00');
        $this->post('/attendance', ['action' => 'break_in']);

        Carbon::setTestNow('2026-11-17 13:00:00');
        $this->post('/attendance', ['action' => 'break_out']);

        Carbon::setTestNow('2026-11-17 15:00:00');
        $this->post('/attendance', ['action' => 'break_in']);

        Carbon::setTestNow('2026-11-17 15:15:00');
        $this->post('/attendance', ['action' => 'break_out']);

        $attendance = AttendanceRecord::where('user_id', $staff->id)->firstOrFail();

        $this->assertDatabaseCount('breaks', 2);

        $this->assertDatabaseHas('breaks', [
            'attendance_id' => $attendance->id,
            'break_start' => '15:00:00',
            'break_end' => '15:15:00',
        ]);
    }

    public function test_staff_can_clock_out(): void
    {
        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        $this->actingAs($staff)->post('/attendance', [
            'action' => 'clock_in',
        ]);

        Carbon::setTestNow('2026-11-17 18:00:00');

        $response = $this->post('/attendance', [
            'action' => 'clock_out',
        ]);

        $response->assertRedirect('/attendance');

        $this->assertDatabaseHas('attendance_records', [
            'user_id' => $staff->id,
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);
    }

    public function test_staff_cannot_clock_out_twice(): void
    {
        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        $this->actingAs($staff)->post('/attendance', [
            'action' => 'clock_in',
        ]);

        Carbon::setTestNow('2026-11-17 18:00:00');
        $this->post('/attendance', ['action' => 'clock_out']);

        Carbon::setTestNow('2026-11-17 19:00:00');
        $this->post('/attendance', ['action' => 'clock_out']);

        $this->assertDatabaseHas('attendance_records', [
            'user_id' => $staff->id,
            'clock_out' => '18:00:00',
        ]);
    }

    public function test_staff_cannot_clock_out_during_break(): void
    {
        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        $this->actingAs($staff)->post('/attendance', [
            'action' => 'clock_in',
        ]);

        Carbon::setTestNow('2026-11-17 12:00:00');
        $this->post('/attendance', ['action' => 'break_in']);

        Carbon::setTestNow('2026-11-17 12:30:00');
        $this->post('/attendance', ['action' => 'clock_out']);

        $this->assertDatabaseHas('attendance_records', [
            'user_id' => $staff->id,
            'clock_out' => null,
        ]);
    }

    public function test_staff_cannot_start_break_before_clock_in(): void
    {
        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        $response = $this->actingAs($staff)->post('/attendance', [
            'action' => 'break_in',
        ]);

        $response->assertRedirect('/attendance');

        $this->assertDatabaseCount('attendance_records', 0);
        $this->assertDatabaseCount('breaks', 0);
    }

    public function test_staff_cannot_end_break_without_active_break(): void
    {
        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        $this->actingAs($staff)->post('/attendance', [
            'action' => 'clock_in',
        ]);

        Carbon::setTestNow('2026-11-17 12:00:00');

        $this->post('/attendance', [
            'action' => 'break_out',
        ]);

        $this->assertDatabaseCount('breaks', 0);

        $this->assertDatabaseHas('attendance_records', [
            'user_id' => $staff->id,
            'clock_out' => null,
        ]);
    }

    public function test_staff_cannot_clock_out_before_clock_in(): void
    {
        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        $response = $this->actingAs($staff)->post('/attendance', [
            'action' => 'clock_out',
        ]);

        $response->assertRedirect('/attendance');

        $this->assertDatabaseCount('attendance_records', 0);
    }

    public function test_staff_cannot_start_break_after_clock_out(): void
    {
        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        $this->actingAs($staff)->post('/attendance', [
            'action' => 'clock_in',
        ]);

        Carbon::setTestNow('2026-11-17 18:00:00');

        $this->post('/attendance', [
            'action' => 'clock_out',
        ]);

        Carbon::setTestNow('2026-11-17 19:00:00');

        $this->post('/attendance', [
            'action' => 'break_in',
        ]);

        $this->assertDatabaseCount('breaks', 0);

        $this->assertDatabaseHas('attendance_records', [
            'user_id' => $staff->id,
            'clock_out' => '18:00:00',
        ]);
    }
}
