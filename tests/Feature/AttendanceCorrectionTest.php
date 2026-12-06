<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\AttendanceRecord;
use App\Models\StampCorrectionRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\AttendanceBreak;

class AttendanceCorrectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_submit_attendance_correction_request(): void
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
            ->post('/attendance/detail/' . $attendance->id . '/request', [
                'clock_in' => '09:30',
                'clock_out' => '18:30',
                'remarks' => '打刻時刻を間違えたため',
            ]);

        $response->assertRedirect('/attendance/list');

        $this->assertDatabaseHas('stamp_correction_requests', [
            'user_id' => $staff->id,
            'attendance_id' => $attendance->id,
            'requested_clock_in' => '09:30',
            'requested_clock_out' => '18:30',
            'remarks' => '打刻時刻を間違えたため',
            'status' => 'pending',
        ]);

        // 承認前なので、元の勤怠は変更されない
        $this->assertDatabaseHas('attendance_records', [
            'id' => $attendance->id,
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $this->assertDatabaseCount('stamp_correction_requests', 1);
    }

    public function test_staff_cannot_submit_duplicate_pending_correction_request(): void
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

        // 1回目の修正申請
        $this->actingAs($staff)
            ->post('/attendance/detail/' . $attendance->id . '/request', [
                'clock_in' => '09:30',
                'clock_out' => '18:30',
                'remarks' => '1回目の修正申請',
            ]);

        // 2回目の修正申請
        $response = $this->post(
            '/attendance/detail/' . $attendance->id . '/request',
            [
                'clock_in' => '10:00',
                'clock_out' => '19:00',
                'remarks' => '2回目の修正申請',
            ]
        );

        // 勤怠詳細画面に戻される
        $response->assertRedirect(
            '/attendance/detail/' . $attendance->id
        );

        // エラーメッセージが設定される
        $response->assertSessionHas(
            'error',
            '承認待ちのため修正はできません。'
        );

        // 修正申請は1件しか登録されない
        $this->assertDatabaseCount('stamp_correction_requests', 1);

        // 1回目の申請内容が維持される
        $this->assertDatabaseHas('stamp_correction_requests', [
            'attendance_id' => $attendance->id,
            'requested_clock_in' => '09:30',
            'requested_clock_out' => '18:30',
            'remarks' => '1回目の修正申請',
            'status' => 'pending',
        ]);
    }

    public function test_staff_cannot_submit_correction_for_other_users_attendance(): void
    {
        // ログインする一般ユーザー
        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        // 別の一般ユーザー
        $otherStaff = User::factory()->create([
            'admin_status' => false,
        ]);

        // 別ユーザーの勤怠データ
        $attendance = AttendanceRecord::create([
            'user_id' => $otherStaff->id,
            'date' => '2026-11-17',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        // 他人の勤怠に対して修正申請を送信
        $response = $this->actingAs($staff)
            ->post('/attendance/detail/' . $attendance->id . '/request', [
                'clock_in' => '09:30',
                'clock_out' => '18:30',
                'remarks' => '他人の勤怠への修正申請',
            ]);

        // 他人の勤怠は取得できないため404
        $response->assertNotFound();

        // 修正申請が登録されていないこと
        $this->assertDatabaseCount('stamp_correction_requests', 0);

        // 元の勤怠データも変更されていないこと
        $this->assertDatabaseHas('attendance_records', [
            'id' => $attendance->id,
            'user_id' => $otherStaff->id,
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);
    }

    public function test_correction_request_requires_clock_in(): void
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
            ->post('/attendance/detail/' . $attendance->id . '/request', [
                'clock_in' => '',
                'clock_out' => '18:00',
                'remarks' => '修正理由',
            ]);

        $response->assertSessionHasErrors('clock_in');

        $this->assertDatabaseCount('stamp_correction_requests', 0);
    }

    public function test_correction_request_requires_clock_out(): void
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
            ->post('/attendance/detail/' . $attendance->id . '/request', [
                'clock_in' => '09:00',
                'clock_out' => '',
                'remarks' => '修正理由',
            ]);

        $response->assertSessionHasErrors('clock_out');

        $this->assertDatabaseCount('stamp_correction_requests', 0);
    }

    public function test_correction_request_requires_remarks(): void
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
            ->post('/attendance/detail/' . $attendance->id . '/request', [
                'clock_in' => '09:00',
                'clock_out' => '18:00',
                'remarks' => '',
            ]);

        $response->assertSessionHasErrors('remarks');

        $this->assertDatabaseCount('stamp_correction_requests', 0);
    }

    public function test_correction_request_rejects_clock_out_before_clock_in(): void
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
            ->post('/attendance/detail/' . $attendance->id . '/request', [
                'clock_in' => '10:00',
                'clock_out' => '09:00',
                'remarks' => '修正理由',
            ]);

        $response->assertSessionHasErrors('clock_out');

        $this->assertDatabaseCount('stamp_correction_requests', 0);
    }

    public function test_correction_request_rejects_break_start_before_clock_in(): void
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

        $break = AttendanceBreak::create([
            'attendance_id' => $attendance->id,
            'break_start' => '12:00:00',
            'break_end' => '13:00:00',
        ]);

        $response = $this->actingAs($staff)
            ->post('/attendance/detail/' . $attendance->id . '/request', [
                'clock_in' => '09:00',
                'clock_out' => '18:00',
                'remarks' => '修正理由',
                'breaks' => [
                    $break->id => [
                        'break_start' => '08:00',
                        'break_end' => '13:00',
                    ],
                ],
            ]);

        $response->assertSessionHasErrors('breaks');

        $this->assertDatabaseCount('stamp_correction_requests', 0);
    }

    public function test_correction_request_rejects_break_end_after_clock_out(): void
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

        $break = AttendanceBreak::create([
            'attendance_id' => $attendance->id,
            'break_start' => '12:00:00',
            'break_end' => '13:00:00',
        ]);

        $response = $this->actingAs($staff)
            ->post('/attendance/detail/' . $attendance->id . '/request', [
                'clock_in' => '09:00',
                'clock_out' => '18:00',
                'remarks' => '修正理由',
                'breaks' => [
                    $break->id => [
                        'break_start' => '12:00',
                        'break_end' => '19:00',
                    ],
                ],
            ]);

        $response->assertSessionHasErrors('breaks');

        $this->assertDatabaseCount('stamp_correction_requests', 0);
    }

    public function test_correction_request_rejects_break_end_before_break_start(): void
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

        $break = AttendanceBreak::create([
            'attendance_id' => $attendance->id,
            'break_start' => '12:00:00',
            'break_end' => '13:00:00',
        ]);

        $response = $this->actingAs($staff)
            ->post('/attendance/detail/' . $attendance->id . '/request', [
                'clock_in' => '09:00',
                'clock_out' => '18:00',
                'remarks' => '修正理由',
                'breaks' => [
                    $break->id => [
                        'break_start' => '13:00',
                        'break_end' => '12:00',
                    ],
                ],
            ]);

        $response->assertSessionHasErrors('breaks');

        $this->assertDatabaseCount('stamp_correction_requests', 0);
    }

    public function test_staff_can_submit_break_correction_request(): void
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

        $break = AttendanceBreak::create([
            'attendance_id' => $attendance->id,
            'break_start' => '12:00:00',
            'break_end' => '13:00:00',
        ]);

        $response = $this->actingAs($staff)
            ->post('/attendance/detail/' . $attendance->id . '/request', [
                'clock_in' => '09:00',
                'clock_out' => '18:00',
                'remarks' => '休憩時刻の修正',
                'breaks' => [
                    $break->id => [
                        'break_start' => '12:15',
                        'break_end' => '13:15',
                    ],
                ],
            ]);

        $response->assertRedirect('/attendance/list');

        $correction = StampCorrectionRequest::where(
            'attendance_id', $attendance->id
        )->firstOrFail();

        $this->assertDatabaseHas('stamp_correction_requests', [
            'id' => $correction->id,
            'status' => 'pending',
        ]);

        // 休憩の修正申請内容が保存されていること
        $this->assertDatabaseHas('stamp_correction_request_breaks', [
            'stamp_correction_request_id' => $correction->id,
            'break_id' => $break->id,
            'requested_break_start' => '12:15',
            'requested_break_end' => '13:15',
        ]);

        // 承認前なので元の休憩時間は変更されない
        $this->assertDatabaseHas('breaks', [
            'id' => $break->id,
            'break_start' => '12:00:00',
            'break_end' => '13:00:00',
        ]);

        $this->assertDatabaseCount('stamp_correction_request_breaks', 1);
    }

    public function test_correction_request_rejects_other_users_break_id(): void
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

        // 他人の勤怠に紐づく休憩
        $otherBreak = AttendanceBreak::create([
            'attendance_id' => $otherAttendance->id,
            'break_start' => '12:00:00',
            'break_end' => '13:00:00',
        ]);

        // 自分の勤怠に他人の休憩IDを指定して申請
        $response = $this->actingAs($staff)
            ->post('/attendance/detail/' . $attendance->id . '/request', [
                'clock_in' => '09:00',
                'clock_out' => '18:00',
                'remarks' => '不正な休憩IDの指定',
                'breaks' => [
                    $otherBreak->id => [
                        'break_start' => '12:15',
                        'break_end' => '13:15',
                    ],
                ],
            ]);

        $response->assertStatus(422);

        $this->assertDatabaseCount('stamp_correction_requests', 0);
        $this->assertDatabaseCount('stamp_correction_request_breaks', 0);

        // 他人の休憩データが変更されていないこと
        $this->assertDatabaseHas('breaks', [
            'id' => $otherBreak->id,
            'break_start' => '12:00:00',
            'break_end' => '13:00:00',
        ]);
    }

    public function test_staff_can_submit_new_break_correction_request(): void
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

        // 既存の休憩データ
        $break = AttendanceBreak::create([
            'attendance_id' => $attendance->id,
            'break_start' => '12:00:00',
            'break_end' => '13:00:00',
        ]);

        // 既存休憩の修正と新規休憩の追加を申請
        $response = $this->actingAs($staff)
            ->post('/attendance/detail/' . $attendance->id . '/request', [
                'clock_in' => '09:00',
                'clock_out' => '18:00',
                'remarks' => '休憩の打刻漏れのため',
                'breaks' => [
                    $break->id => [
                        'break_start' => '12:15',
                        'break_end' => '13:15',
                    ],
                ],
                'new_break' => [
                    'break_start' => '16:00',
                    'break_end' => '16:15',
                ],
            ]);

        $response->assertRedirect('/attendance/list');

        $correction = StampCorrectionRequest::where(
            'attendance_id', $attendance->id
        )->firstOrFail();

        // 修正申請が承認待ちで保存されていること
        $this->assertDatabaseHas('stamp_correction_requests', [
            'id' => $correction->id,
            'status' => 'pending',
        ]);

        // 既存休憩の修正内容が保存されていること
        $this->assertDatabaseHas('stamp_correction_request_breaks', [
            'stamp_correction_request_id' => $correction->id,
            'break_id' => $break->id,
            'requested_break_start' => '12:15',
            'requested_break_end' => '13:15',
        ]);

        // 追加休憩の申請内容が保存されていること
        $this->assertDatabaseHas('stamp_correction_request_breaks', [
            'stamp_correction_request_id' => $correction->id,
            'break_id' => null,
            'requested_break_start' => '16:00',
            'requested_break_end' => '16:15',
        ]);

        // 申請された休憩明細は2件
        $this->assertDatabaseCount('stamp_correction_request_breaks', 2);

        // 承認前なので既存休憩は変更されない
        $this->assertDatabaseHas('breaks', [
            'id' => $break->id,
            'break_start' => '12:00:00',
            'break_end' => '13:00:00',
        ]);

        // 承認前なので実際の休憩記録は1件のまま
        $this->assertDatabaseCount('breaks', 1);
    }

    public function test_staff_can_submit_correction_with_empty_new_break(): void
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

        $break = AttendanceBreak::create([
            'attendance_id' => $attendance->id,
            'break_start' => '12:00:00',
            'break_end' => '13:00:00',
        ]);

        // 追加休憩欄を空白にして申請
        $response = $this->actingAs($staff)
            ->post('/attendance/detail/' . $attendance->id . '/request', [
                'clock_in' => '09:00',
                'clock_out' => '18:00',
                'remarks' => '既存休憩の修正',
                'breaks' => [
                    $break->id => [
                        'break_start' => '12:15',
                        'break_end' => '13:15',
                    ],
                ],
                'new_break' => [
                    'break_start' => '',
                    'break_end' => '',
                ],
            ]);

        $response->assertRedirect('/attendance/list');

        $correction = StampCorrectionRequest::where(
            'attendance_id', $attendance->id
        )->firstOrFail();

        // 既存休憩の修正内容が保存されていること
        $this->assertDatabaseHas('stamp_correction_request_breaks', [
            'stamp_correction_request_id' => $correction->id,
            'break_id' => $break->id,
            'requested_break_start' => '12:15',
            'requested_break_end' => '13:15',
        ]);

        // 追加休憩の申請データが存在しないこと
        $this->assertDatabaseMissing('stamp_correction_request_breaks', [
            'stamp_correction_request_id' => $correction->id,
            'break_id' => null,
        ]);

        // 休憩明細は既存休憩分の1件のみ
        $this->assertDatabaseCount('stamp_correction_request_breaks', 1);
    }

    private function assertInvalidNewBreak(
        string $breakStart,
        string $breakEnd,
        string $errorKey
    ): void {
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
            ->post('/attendance/detail/' . $attendance->id . '/request', [
                'clock_in' => '09:00',
                'clock_out' => '18:00',
                'remarks' => '休憩の打刻漏れのため',
                'new_break' => [
                    'break_start' => $breakStart,
                    'break_end' => $breakEnd,
                ],
            ]);

        // バリデーションエラーが発生すること
        $response->assertSessionHasErrors($errorKey);

        // 修正申請が保存されないこと
        $this->assertDatabaseCount('stamp_correction_requests', 0);

        // 休憩明細が保存されないこと
        $this->assertDatabaseCount('stamp_correction_request_breaks', 0);

        // 実際の休憩記録も作成されないこと
        $this->assertDatabaseCount('breaks', 0);
    }

    // 追加休憩の終了時刻が未入力
    public function test_new_break_requires_end_time(): void
    {
        $this->assertInvalidNewBreak(
            '16:00',
            '',
            'new_break.break_end'
        );
    }

    // 追加休憩の開始時刻が未入力
    public function test_new_break_requires_start_time(): void
    {
        $this->assertInvalidNewBreak(
            '',
            '16:15',
            'new_break.break_start'
        );
    }

    // 追加休憩の開始時刻が出勤時刻より前
    public function test_new_break_rejects_start_before_clock_in(): void
    {
        $this->assertInvalidNewBreak(
            '08:00',
            '10:00',
            'new_break.break_start'
        );
    }

    // 追加休憩の終了時刻が退勤時刻より後
    public function test_new_break_rejects_end_after_clock_out(): void
    {
        $this->assertInvalidNewBreak(
            '17:00',
            '19:00',
            'new_break.break_end'
        );
    }

    // 追加休憩の終了時刻が開始時刻より前
    public function test_new_break_rejects_end_before_start(): void
    {
        $this->assertInvalidNewBreak(
            '16:15',
            '16:00',
            'new_break.break_start'
        );
    }

    // 追加休憩の開始時刻と終了時刻が同じ
    public function test_new_break_rejects_same_start_and_end(): void
    {
        $this->assertInvalidNewBreak(
            '16:00',
            '16:00',
            'new_break.break_start'
        );
    }
}