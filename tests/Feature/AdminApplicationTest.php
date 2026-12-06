<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\AttendanceRecord;
use App\Models\AttendanceBreak;
use App\Models\StampCorrectionRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_approve_correction_with_new_break(): void
    {
        // 一般ユーザーを作成
        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        // 管理者を作成
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        // 元の勤怠データを作成
        $attendance = AttendanceRecord::create([
            'user_id' => $staff->id,
            'date' => '2026-11-17',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        // 既存の休憩データを作成
        $break = AttendanceBreak::create([
            'attendance_id' => $attendance->id,
            'break_start' => '12:00:00',
            'break_end' => '13:00:00',
        ]);

        // 承認待ちの修正申請を作成
        $correction = StampCorrectionRequest::create([
            'user_id' => $staff->id,
            'attendance_id' => $attendance->id,
            'requested_clock_in' => '09:15:00',
            'requested_clock_out' => '18:30:00',
            'remarks' => '打刻時刻の修正と休憩の追加',
            'status' => 'pending',
        ]);

        // 既存休憩の修正申請
        $correction->correctionBreaks()->create([
            'break_id' => $break->id,
            'requested_break_start' => '12:15:00',
            'requested_break_end' => '13:15:00',
        ]);

        // 追加休憩の申請
        $correction->correctionBreaks()->create([
            'break_id' => null,
            'requested_break_start' => '16:00:00',
            'requested_break_end' => '16:15:00',
        ]);

        // 管理者として修正申請を承認
        $response = $this->actingAs($admin)
            ->post('/stamp_correction_request/approve/' . $correction->id);

        // 管理者の申請一覧へ遷移すること
        $response->assertRedirect(
            route('admin.application.detail', $correction->id)
        );

        // 出勤・退勤時刻が更新されていること
        $this->assertDatabaseHas('attendance_records', [
            'id' => $attendance->id,
            'clock_in' => '09:15:00',
            'clock_out' => '18:30:00',
            'comment' => $correction->remarks,
        ]);

        // 既存休憩が更新されていること
        $this->assertDatabaseHas('breaks', [
            'id' => $break->id,
            'attendance_id' => $attendance->id,
            'break_start' => '12:15:00',
            'break_end' => '13:15:00',
        ]);

        // 追加休憩が作成されていること
        $this->assertDatabaseHas('breaks', [
            'attendance_id' => $attendance->id,
            'break_start' => '16:00:00',
            'break_end' => '16:15:00',
        ]);

        // 実際の休憩レコードが2件になっていること
        $this->assertDatabaseCount('breaks', 2);

        // 修正申請が承認済みになっていること
        $this->assertDatabaseHas('stamp_correction_requests', [
            'id' => $correction->id,
            'status' => 'approved',
        ]);
    }
}