<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo(now()->setDate(2026, 12, 6)->setTime(10, 0));
    }

    // テスト用の勤怠データを作成する
    private function createAttendance(
        User $user,
        string $date,
        string $clockIn,
        string $clockOut
    ): void {
        $attendance = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => $date,
            'clock_in' => $clockIn,
            'clock_out' => $clockOut,
        ]);

        $attendance->breaks()->create([
            'break_start' => '12:00:00',
            'break_end' => '13:00:00',
        ]);
    }

    // ID20：ゲストはレポートページにアクセスできない
    public function test_guest_cannot_access_attendance_report(): void
    {
        $this->get('/attendance/report')
            ->assertRedirect('/login');
    }

    // ID20：認証ユーザーの統計情報が正しく計算される
    public function test_attendance_report_calculates_statistics_correctly(): void
    {
        $user = User::factory()->create();

        // 集計対象期間外の勤怠
        $this->createAttendance(
            $user, '2026-06-30', '09:00:00', '18:00:00'
        );

        // 集計対象期間内の勤怠
        $this->createAttendance(
            $user, '2026-11-30', '09:00:00', '19:00:00'
        );

        $this->createAttendance(
            $user, '2026-12-01', '09:00:00', '18:00:00'
        );

        $this->createAttendance(
            $user, '2026-12-02', '09:30:00', '17:30:00'
        );

        $this->createAttendance(
            $user, '2026-12-03', '09:00:00', '21:00:00'
        );

        // 他ユーザーの勤怠は集計対象外
        $otherUser = User::factory()->create();

        $this->createAttendance(
            $otherUser, '2026-12-01', '09:00:00', '18:00:00'
        );

        $response = $this->actingAs($user)
            ->get('/attendance/report');

        $response->assertOk();
        $response->assertViewIs('reports.index');

        // 基本サマリー
        $response->assertViewHas('summary', [
            'total_work_minutes' => 2100,
            'total_overtime_minutes' => 240,
            'avg_work_minutes' => 525,
        ]);

        // 月別推移
        $response->assertViewHas('monthlyTrend', [
            [
                'month' => '2026-07',
                'work_minutes' => 0,
                'overtime_minutes' => 0,
            ],
            [
                'month' => '2026-08',
                'work_minutes' => 0,
                'overtime_minutes' => 0,
            ],
            [
                'month' => '2026-09',
                'work_minutes' => 0,
                'overtime_minutes' => 0,
            ],
            [
                'month' => '2026-10',
                'work_minutes' => 0,
                'overtime_minutes' => 0,
            ],
            [
                'month' => '2026-11',
                'work_minutes' => 540,
                'overtime_minutes' => 60,
            ],
            [
                'month' => '2026-12',
                'work_minutes' => 1560,
                'overtime_minutes' => 180,
            ],
        ]);

        // 異常勤怠
        $response->assertViewHas('anomalies', [
            'late_count' => 1,
            'early_leave_count' => 1,
            'long_work_count' => 1,
        ]);
    }

    // ID20：勤怠記録がない場合も安全に処理される
    public function test_attendance_report_handles_empty_records(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get('/attendance/report');

        $response->assertOk();
        $response->assertViewIs('reports.index');

        $response->assertViewHas('summary', [
            'total_work_minutes' => 0,
            'total_overtime_minutes' => 0,
            'avg_work_minutes' => 0,
        ]);

        $monthlyTrend = $response->viewData('monthlyTrend');

        $this->assertCount(6, $monthlyTrend);

        foreach ($monthlyTrend as $month) {
            $this->assertSame(0, $month['work_minutes']);
            $this->assertSame(0, $month['overtime_minutes']);
        }

        $response->assertViewHas('anomalies', [
            'late_count' => 0,
            'early_leave_count' => 0,
            'long_work_count' => 0,
        ]);
    }
}