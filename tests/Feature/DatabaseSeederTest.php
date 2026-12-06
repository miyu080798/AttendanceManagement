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
        $this->assertDatabaseCount('users', 6);
        $this->assertSame(1, User::where('admin_status', true)->count());
        $this->assertSame(5, User::where('admin_status', false)->count());

        // 勤怠・休憩データの登録件数
        $this->assertSame(100, AttendanceRecord::count());
        $this->assertSame(100, AttendanceBreak::count());

        // 管理者の登録内容
        $admin = User::where('email', 'admin@example.com')->firstOrFail();

        $this->assertTrue($admin->admin_status);
        $this->assertTrue($admin->hasVerifiedEmail());
        $this->assertTrue(Hash::check('password123', $admin->password));

        // 一般ユーザーの登録内容
        $staff = User::where('email', 'user1@example.com')->firstOrFail();

        $this->assertFalse($staff->admin_status);
        $this->assertTrue($staff->hasVerifiedEmail());
        $this->assertTrue(Hash::check('password123', $staff->password));

        // 一般ユーザーごとに20件の勤怠があること
        foreach (User::where('admin_status', false)->get() as $user) {
            $this->assertSame(20, $user->attendanceRecords()->count());
        }

        // 当日の勤怠が登録されていないこと
        $this->assertSame(
            0,
            AttendanceRecord::whereDate('date', now()->toDateString())->count()
        );
    }
}