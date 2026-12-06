<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\AttendanceRecord;
use App\Models\AttendanceBreak;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_creates_expected_data(): void
    {
        $this->seed();

        // ユーザーの登録件数
        $this->assertDatabaseCount('users', 3);
        $this->assertSame(1, User::where('admin_status', true)->count());
        $this->assertSame(2, User::where('admin_status', false)->count());

        // 勤怠・休憩データの登録件数
        $this->assertSame(132, AttendanceRecord::count());
        $this->assertSame(132, AttendanceBreak::count());

        // 各ユーザーの登録内容
        for ($i = 1; $i <= 3; $i++) {
            $user = User::where(
                'email',
                'user' . $i . '@example.com'
            )->firstOrFail();

            $this->assertSame($i === 3, $user->admin_status);
            $this->assertTrue($user->hasVerifiedEmail());
            $this->assertTrue(Hash::check('password', $user->password));

            $this->assertSame(
                $i === 1 ? 92 : 20,
                $user->attendanceRecords()->count()
            );
        }

        // 当日の勤怠が登録されていないこと
        $this->assertSame(
            0,
            AttendanceRecord::whereDate('date', now()->toDateString())->count()
        );
    }

    public function test_seeded_user_report_matches_requirements(): void
    {
        $this->withoutVite();
        $this->seed();

        $user = User::where('email', 'user1@example.com')->firstOrFail();

        $response = $this->actingAs($user)
            ->get('/attendance/report');

        $response->assertOk();

        // 採点要件の基本サマリー
        $response->assertViewHas('summary', [
            'total_work_minutes' => 44640,
            'total_overtime_minutes' => 600,
            'avg_work_minutes' => 485,
        ]);

        // 採点要件の異常検知
        $response->assertViewHas('anomalies', [
            'late_count' => 2,
            'early_leave_count' => 1,
            'long_work_count' => 1,
        ]);
    }
}