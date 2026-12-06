<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\AttendanceRecord;
use App\Models\StampCorrectionRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceApplicationListTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_staff_can_view_application_list(): void
    {
        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        $response = $this->actingAs($staff)
            ->get('/stamp_correction_request/list');

        $response->assertOk();

        $response->assertViewIs('user.user-application-list');

        $response->assertViewHas('formattedApplications');
    }

    public function test_staff_can_view_own_pending_application(): void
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

        $correction = StampCorrectionRequest::create([
            'user_id' => $staff->id,
            'attendance_id' => $attendance->id,
            'requested_clock_in' => '09:30',
            'requested_clock_out' => '18:30',
            'remarks' => '打刻時刻の修正',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($staff)
            ->get('/stamp_correction_request/list');

        $response->assertOk();

        $response->assertViewHas(
            'formattedApplications',
            function ($applications) use ($attendance, $correction) {
                return $applications->count() === 1
                    && $applications->first()['id'] === $attendance->id
                    && $applications->first()['approval_status'] === '承認待ち'
                    && $applications->first()['date'] === '2026/11/17'
                    && $applications->first()['comment'] === '打刻時刻の修正'
                    && $applications->first()['application_date']
                        === $correction->created_at->format('Y/m/d');
            }
        );
    }

    public function test_staff_can_view_own_approved_application(): void
    {
        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        $attendance = AttendanceRecord::create([
            'user_id' => $staff->id,
            'date' => '2026-11-17',
            'clock_in' => '09:30:00',
            'clock_out' => '18:30:00',
        ]);

        $correction = StampCorrectionRequest::create([
            'user_id' => $staff->id,
            'attendance_id' => $attendance->id,
            'requested_clock_in' => '09:30',
            'requested_clock_out' => '18:30',
            'remarks' => '承認済みの修正申請',
            'status' => 'approved',
        ]);

        $response = $this->actingAs($staff)
            ->get('/stamp_correction_request/list');

        $response->assertOk();

        $response->assertViewHas(
            'formattedApplications',
            function ($applications) use ($attendance, $correction) {
                return $applications->count() === 1
                    && $applications->first()['id'] === $attendance->id
                    && $applications->first()['approval_status'] === '承認済み'
                    && $applications->first()['date'] === '2026/11/17'
                    && $applications->first()['comment'] === '承認済みの修正申請'
                    && $applications->first()['application_date']
                        === $correction->created_at->format('Y/m/d');
            }
        );
    }

    public function test_staff_cannot_view_other_users_applications(): void
    {
        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        $otherStaff = User::factory()->create([
            'admin_status' => false,
        ]);

        // 自分の勤怠
        $attendance = AttendanceRecord::create([
            'user_id' => $staff->id,
            'date' => '2026-11-17',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        // 他人の勤怠
        $otherAttendance = AttendanceRecord::create([
            'user_id' => $otherStaff->id,
            'date' => '2026-11-17',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        // 自分の修正申請
        StampCorrectionRequest::create([
            'user_id' => $staff->id,
            'attendance_id' => $attendance->id,
            'requested_clock_in' => '09:30',
            'requested_clock_out' => '18:30',
            'remarks' => '自分の修正申請',
            'status' => 'pending',
        ]);

        // 他人の修正申請
        StampCorrectionRequest::create([
            'user_id' => $otherStaff->id,
            'attendance_id' => $otherAttendance->id,
            'requested_clock_in' => '10:00',
            'requested_clock_out' => '19:00',
            'remarks' => '他人の修正申請',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($staff)
            ->get('/stamp_correction_request/list');

        $response->assertOk();

        $response->assertViewHas(
            'formattedApplications',
            function ($applications) use ($attendance) {
                return $applications->count() === 1
                    && $applications->first()['id'] === $attendance->id
                    && $applications->first()['comment'] === '自分の修正申請';
            }
        );

        $response->assertDontSee('他人の修正申請');
    }

    public function test_staff_can_access_attendance_details_from_application_list(): void
    {
        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        // 承認待ち申請に対応する勤怠
        $pendingAttendance = AttendanceRecord::create([
            'user_id' => $staff->id,
            'date' => '2026-11-17',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        // 承認済み申請に対応する勤怠
        $approvedAttendance = AttendanceRecord::create([
            'user_id' => $staff->id,
            'date' => '2026-11-18',
            'clock_in' => '09:30:00',
            'clock_out' => '18:30:00',
        ]);

        // 承認待ち申請
        StampCorrectionRequest::create([
            'user_id' => $staff->id,
            'attendance_id' => $pendingAttendance->id,
            'requested_clock_in' => '09:30',
            'requested_clock_out' => '18:30',
            'remarks' => '承認待ちの修正申請',
            'status' => 'pending',
        ]);

        // 承認済み申請
        StampCorrectionRequest::create([
            'user_id' => $staff->id,
            'attendance_id' => $approvedAttendance->id,
            'requested_clock_in' => '09:30',
            'requested_clock_out' => '18:30',
            'remarks' => '承認済みの修正申請',
            'status' => 'approved',
        ]);

        $response = $this->actingAs($staff)
            ->get('/stamp_correction_request/list');

        $response->assertOk();

        // 承認待ち申請の詳細リンク
        $response->assertSee(
            'href="' . url('/attendance/detail/' . $pendingAttendance->id) . '"',
            false
        );

        // 承認済み申請の詳細リンク
        $response->assertSee(
            'href="' . url('/attendance/detail/' . $approvedAttendance->id) . '"',
            false
        );

        // 承認待ち申請の詳細画面
        $this->get('/attendance/detail/' . $pendingAttendance->id)
            ->assertOk()
            ->assertViewIs('user.attendance-detail')
            ->assertViewHas('pendingApplication', true);

        // 承認済み申請の詳細画面
        $this->get('/attendance/detail/' . $approvedAttendance->id)
            ->assertOk()
            ->assertViewIs('user.attendance-detail')
            ->assertViewHas('pendingApplication', false);
    }

    public function test_applications_are_displayed_in_correct_tabs(): void
    {
        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        // 承認待ち申請の勤怠
        $pendingAttendance = AttendanceRecord::create([
            'user_id' => $staff->id,
            'date' => '2026-11-17',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        // 承認済み申請の勤怠
        $approvedAttendance = AttendanceRecord::create([
            'user_id' => $staff->id,
            'date' => '2026-11-18',
            'clock_in' => '09:30:00',
            'clock_out' => '18:30:00',
        ]);

        StampCorrectionRequest::create([
            'user_id' => $staff->id,
            'attendance_id' => $pendingAttendance->id,
            'requested_clock_in' => '09:30',
            'requested_clock_out' => '18:30',
            'remarks' => '承認待ちの申請理由',
            'status' => 'pending',
        ]);

        StampCorrectionRequest::create([
            'user_id' => $staff->id,
            'attendance_id' => $approvedAttendance->id,
            'requested_clock_in' => '09:30',
            'requested_clock_out' => '18:30',
            'remarks' => '承認済みの申請理由',
            'status' => 'approved',
        ]);

        $response = $this->actingAs($staff)
            ->get('/stamp_correction_request/list');

        $response->assertOk();

        // HTMLを取得
        $html = $response->getContent();

        // HTMLをタブごとに取得
        $document = new \DOMDocument();

        $document->loadHTML(
            '<?xml encoding="UTF-8">' . $html,
            LIBXML_NOERROR | LIBXML_NOWARNING
        );

        $xpath = new \DOMXPath($document);

        $pendingContent = $xpath
            ->query('//*[@id="content1"]')
            ->item(0);

        $approvedContent = $xpath
            ->query('//*[@id="content2"]')
            ->item(0);

        // 各タブの存在確認
        $this->assertNotNull($pendingContent);
        $this->assertNotNull($approvedContent);

        // 承認待ちタブの確認
        $this->assertStringContainsString(
            '承認待ちの申請理由',
            $pendingContent->textContent
        );

        $this->assertStringNotContainsString(
            '承認済みの申請理由',
            $pendingContent->textContent
        );

        // 承認済みタブの確認
        $this->assertStringContainsString(
            '承認済みの申請理由',
            $approvedContent->textContent
        );

        $this->assertStringNotContainsString(
            '承認待ちの申請理由',
            $approvedContent->textContent
        );
    }
}