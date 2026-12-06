<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AttendanceCascadeDeleteTest extends TestCase
{
    use RefreshDatabase;

    public function test_deleting_attendance_cascades_to_related_records(): void
    {
        // 検証用ユーザーの作成
        $user = User::factory()->create();

        // 検証用勤怠データの作成
        $attendance = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-01',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        // 検証用休憩データの作成
        $break = $attendance->breaks()->create([
            'break_start' => '12:00:00',
            'break_end' => '13:00:00',
        ]);

        // 検証用修正申請の作成
        $correction = $attendance->applications()->create([
            'user_id' => $user->id,
            'requested_clock_in' => '09:15:00',
            'requested_clock_out' => '18:30:00',
            'remarks' => 'CASCADE動作確認',
            'status' => 'pending',
        ]);

        // 既存休憩の修正申請
        $correctionBreak = $correction->correctionBreaks()->create([
            'break_id' => $break->id,
            'requested_break_start' => '12:15:00',
            'requested_break_end' => '13:15:00',
        ]);

        // 新規休憩の追加申請
        $newCorrectionBreak = $correction->correctionBreaks()->create([
            'break_id' => null,
            'requested_break_start' => '16:00:00',
            'requested_break_end' => '16:15:00',
        ]);

        // 削除前のデータ件数確認
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('attendance_records', 1);
        $this->assertDatabaseCount('breaks', 1);
        $this->assertDatabaseCount('stamp_correction_requests', 1);
        $this->assertDatabaseCount('stamp_correction_request_breaks', 2);

        // 勤怠データの削除
        DB::table('attendance_records')
            ->where('id', $attendance->id)
            ->delete();

        // ユーザーが削除されていないことを確認
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
        ]);

        // 勤怠データが削除されたことを確認
        $this->assertDatabaseMissing('attendance_records', [
            'id' => $attendance->id,
        ]);

        // 休憩データが連動削除されたことを確認
        $this->assertDatabaseMissing('breaks', [
            'id' => $break->id,
        ]);

        // 修正申請が連動削除されたことを確認
        $this->assertDatabaseMissing('stamp_correction_requests', [
            'id' => $correction->id,
        ]);

        // 既存休憩の修正申請が連動削除されたことを確認
        $this->assertDatabaseMissing('stamp_correction_request_breaks', [
            'id' => $correctionBreak->id,
        ]);

        // 新規休憩の追加申請が連動削除されたことを確認
        $this->assertDatabaseMissing('stamp_correction_request_breaks', [
            'id' => $newCorrectionBreak->id,
        ]);
    }
}