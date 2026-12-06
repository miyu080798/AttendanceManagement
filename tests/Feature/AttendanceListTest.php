<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\AttendanceRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\AttendanceBreak;
use App\Models\StampCorrectionRequest;

class AttendanceListTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_view_own_attendance_list(): void
    {
        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        AttendanceRecord::create([
            'user_id' => $staff->id,
            'date' => '2026-11-17',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $response = $this->actingAs($staff)
            ->get('/attendance/list');

        $response->assertOk();
        $response->assertViewIs('user.attendance-list');
        $response->assertViewHas('attendances', function ($attendances) use ($staff) {
            return $attendances->count() === 1
                && $attendances->first()->user_id === $staff->id;
        });
    }

    public function test_staff_cannot_view_other_users_attendance_in_list(): void
    {
        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        $otherStaff = User::factory()->create([
            'admin_status' => false,
        ]);

        AttendanceRecord::create([
            'user_id' => $otherStaff->id,
            'date' => '2026-11-17',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $response = $this->actingAs($staff)
            ->get('/attendance/list');

        $response->assertOk();
        $response->assertViewHas('attendances', function ($attendances) {
            return $attendances->isEmpty();
        });
    }

    public function test_staff_can_view_own_attendance_detail(): void
    {
        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        $attendance = AttendanceRecord::create([
            'user_id' => $staff->id,
            'date' => '2026-11-17',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $response = $this->actingAs($staff)
            ->get('/attendance/detail/' . $attendance->id);

        $response->assertOk();
        $response->assertViewIs('user.attendance-detail');
        $response->assertViewHas('attendance', function ($viewAttendance) use ($attendance) {
            return $viewAttendance->id === $attendance->id;
        });
    }

    public function test_staff_cannot_view_other_users_attendance_detail(): void
    {
        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        $otherStaff = User::factory()->create([
            'admin_status' => false,
        ]);

        $attendance = AttendanceRecord::create([
            'user_id' => $otherStaff->id,
            'date' => '2026-11-17',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $response = $this->actingAs($staff)
            ->get('/attendance/detail/' . $attendance->id);

        $response->assertNotFound();
    }

   protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->travelTo(
            \Carbon\Carbon::parse('2026-11-24 10:00:00')
        );
    }

    protected function tearDown(): void
    {
        $this->travelBack();

        parent::tearDown();
    }

    public function test_attendance_list_calculates_break_and_work_time(): void
    {
        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        $attendance = AttendanceRecord::create([
            'user_id' => $staff->id,
            'date' => '2026-11-17',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        AttendanceBreak::create([
            'attendance_id' => $attendance->id,
            'break_start' => '12:00:00',
            'break_end' => '13:00:00',
        ]);

        AttendanceBreak::create([
            'attendance_id' => $attendance->id,
            'break_start' => '15:00:00',
            'break_end' => '15:15:00',
        ]);

        $response = $this->actingAs($staff)
            ->get('/attendance/list');

        $response->assertOk();

        $response->assertViewHas('attendances', function ($attendances) {
            $attendance = $attendances->first();

            return $attendances->count() === 1
                && $attendance->total_break_minutes === 75
                && $attendance->formatted_break_time === '1:15'
                && $attendance->formatted_work_time === '7:45';
        });
    }

    public function test_attendance_detail_detects_pending_correction_request(): void
    {
        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        $attendance = AttendanceRecord::create([
            'user_id' => $staff->id,
            'date' => '2026-11-17',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        StampCorrectionRequest::create([
            'user_id' => $staff->id,
            'attendance_id' => $attendance->id,
            'requested_clock_in' => '09:30:00',
            'requested_clock_out' => '18:00:00',
            'remarks' => '出勤時刻の修正',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($staff)
            ->get('/attendance/detail/' . $attendance->id);

        $response->assertOk();

        $response->assertViewHas('pendingApplication', true);
    }

    public function test_attendance_list_displays_current_month_only(): void
    {
        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        // 前月の勤怠
        AttendanceRecord::create([
            'user_id' => $staff->id,
            'date' => '2026-10-17',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        // 当月の勤怠
        $currentAttendance = AttendanceRecord::create([
            'user_id' => $staff->id,
            'date' => '2026-11-17',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        // 翌月の勤怠
        AttendanceRecord::create([
            'user_id' => $staff->id,
            'date' => '2026-12-17',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $response = $this->actingAs($staff)
            ->get('/attendance/list');

        $response->assertOk();

        $response->assertViewHas('attendances', function ($attendances) use ($currentAttendance) {
            return $attendances->count() === 1
                && $attendances->first()->id === $currentAttendance->id;
        });
    }

    public function test_attendance_list_displays_selected_month_only(): void
    {
        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        // 前月の勤怠
        $previousAttendance = AttendanceRecord::create([
            'user_id' => $staff->id,
            'date' => '2026-10-17',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        // 当月の勤怠
        AttendanceRecord::create([
            'user_id' => $staff->id,
            'date' => '2026-11-17',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        // 翌月の勤怠
        $nextAttendance = AttendanceRecord::create([
            'user_id' => $staff->id,
            'date' => '2026-12-17',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        // 前月の勤怠取得
        $response = $this->actingAs($staff)
            ->get('/attendance/list?date=2026-10');

        $response->assertOk();

        $response->assertViewHas('attendances', function ($attendances) use ($previousAttendance) {
            return $attendances->count() === 1
                && $attendances->first()->id === $previousAttendance->id;
        });

        // 翌月の勤怠取得
        $response = $this->actingAs($staff)
            ->get('/attendance/list?date=2026-12');

        $response->assertOk();

        $response->assertViewHas('attendances', function ($attendances) use ($nextAttendance) {
            return $attendances->count() === 1
                && $attendances->first()->id === $nextAttendance->id;
        });
    }

    public function test_attendance_list_displays_empty_month(): void
    {
        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        // 当月の勤怠
        AttendanceRecord::create([
            'user_id' => $staff->id,
            'date' => '2026-11-17',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        // 勤怠記録が存在しない月を指定
        $response = $this->actingAs($staff)
            ->get('/attendance/list?date=2026-12');

        $response->assertOk();

        $response->assertViewHas('attendances', function ($attendances) {
            return $attendances->isEmpty();
        });
    }

    public function test_attendance_list_displays_correct_month_links(): void
    {
        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        // 当月の前月・翌月リンク
        $response = $this->actingAs($staff)
            ->get('/attendance/list');

        $response->assertOk();
        $response->assertSee('href="?date=2026-10"', false);
        $response->assertSee('href="?date=2026-12"', false);

        // 12月から翌年1月への切り替え
        $response = $this->actingAs($staff)
            ->get('/attendance/list?date=2026-12');

        $response->assertOk();
        $response->assertSee('href="?date=2026-11"', false);
        $response->assertSee('href="?date=2027-01"', false);

        // 1月から前年12月への切り替え
        $response = $this->actingAs($staff)
            ->get('/attendance/list?date=2027-01');

        $response->assertOk();
        $response->assertSee('href="?date=2026-12"', false);
        $response->assertSee('href="?date=2027-02"', false);
    }

    public function test_attendance_list_displays_all_days_of_month(): void
    {
        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        // 11月17日の勤怠データのみ登録
        $attendance = AttendanceRecord::create([
            'user_id' => $staff->id,
            'date' => '2026-11-17',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $response = $this->actingAs($staff)
            ->get('/attendance/list');

        $response->assertOk();

        $records = $response->viewData('formattedAttendanceRecords');

        // 11月の全日付が生成されていること
        $this->assertCount(30, $records);

        // 最初と最後の日付を確認
        $this->assertSame('11/01(日)', $records[0]['date']);
        $this->assertSame('11/30(月)', $records[29]['date']);

        // 勤怠記録がある日の確認
        $this->assertSame('11/17(火)', $records[16]['date']);
        $this->assertSame(
            $attendance->id,
            $records[16]['attendance']->id
        );

        // 勤怠記録がない日の確認
        $this->assertNull($records[0]['attendance']);
    }
}