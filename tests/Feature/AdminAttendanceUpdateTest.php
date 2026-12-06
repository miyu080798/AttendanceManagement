<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAttendanceUpdateTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $staff;
    private AttendanceRecord $attendance;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $this->staff = User::factory()->create([
            'admin_status' => false,
        ]);

        $this->attendance = AttendanceRecord::create([
            'user_id' => $this->staff->id,
            'date' => '2026-12-01',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
            'comment' => '修正前の備考',
        ]);
    }

    private function createCorrectionApplication(string $status): void
    {
        $this->attendance->applications()->create([
            'user_id' => $this->staff->id,
            'requested_clock_in' => '09:30:00',
            'requested_clock_out' => '18:30:00',
            'remarks' => '修正申請の備考',
            'status' => $status,
        ]);
    }

    // 承認待ちの申請がない場合は編集可能
    public function test_admin_can_edit_attendance_without_pending_application(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('admin.attendance.detail', $this->attendance->id));

        $response->assertOk()
            ->assertViewHas('pendingApplication', false)
            ->assertSee('type="submit">修正</button>', false)
            ->assertDontSee('承認待ちのため修正はできません。');
    }

    // 承認待ちの場合は編集不可
    public function test_admin_cannot_edit_attendance_with_pending_application(): void
    {
        $this->createCorrectionApplication('pending');

        $response = $this->actingAs($this->admin)
            ->get(route('admin.attendance.detail', $this->attendance->id));

        $response->assertOk()
            ->assertViewHas('pendingApplication', true)
            ->assertSee('承認待ちのため修正はできません。')
            ->assertDontSee('type="submit">修正</button>', false)
            ->assertSee('disabled', false);
    }

    // 直接POSTを送信しても承認待ちの勤怠は更新できない
    public function test_admin_cannot_update_attendance_with_pending_application(): void
    {
        $this->createCorrectionApplication('pending');

        $response = $this->actingAs($this->admin)
            ->post(route('admin.attendance.update', $this->attendance->id), [
                'clock_in' => '10:00',
                'clock_out' => '19:00',
                'remarks' => '管理者による修正',
            ]);

        $response->assertRedirect(
            route('admin.attendance.detail', $this->attendance->id)
        )->assertSessionHas(
            'error',
            '承認待ちのため修正はできません。'
        );

        $this->assertDatabaseHas('attendance_records', [
            'id' => $this->attendance->id,
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
            'comment' => '修正前の備考',
        ]);
    }

    // 承認済みの場合は管理者による修正が可能
    public function test_admin_can_update_attendance_with_approved_application(): void
    {
        $this->createCorrectionApplication('approved');

        $response = $this->actingAs($this->admin)
            ->post(route('admin.attendance.update', $this->attendance->id), [
                'clock_in' => '10:00',
                'clock_out' => '19:00',
                'remarks' => '管理者による修正',
            ]);

        $response->assertRedirect(
            route('admin.attendance.detail', $this->attendance->id)
        )->assertSessionHas('success');

        $this->assertDatabaseHas('attendance_records', [
            'id' => $this->attendance->id,
            'clock_in' => '10:00',
            'clock_out' => '19:00',
            'comment' => '管理者による修正',
        ]);
    }
}