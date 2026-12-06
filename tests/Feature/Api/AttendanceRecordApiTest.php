<?php

namespace Tests\Feature\Api;

use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AttendanceRecordApiTest extends TestCase
{
    use RefreshDatabase;

    private const ENDPOINT = '/api/v1/attendance-records';

    // テスト用の勤怠データを作成する
    private function createAttendance(User $user): AttendanceRecord
    {
        return AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-01',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
            'comment' => 'テスト勤怠',
        ]);
    }

    // ID17：勤怠一覧を取得できる
    public function test_can_get_attendance_records(): void
    {
        $user = User::factory()->create();
        $attendance = $this->createAttendance($user);

        $this->getJson(self::ENDPOINT)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $attendance->id)
            ->assertJsonStructure([
                'data',
                'meta' => [
                    'current_page',
                    'last_page',
                    'per_page',
                    'total',
                ],
            ])
            ->assertJsonPath('meta.total', 1);
    }

    // ID17：勤怠詳細を取得できる
    public function test_can_get_attendance_record_detail(): void
    {
        $user = User::factory()->create();
        $attendance = $this->createAttendance($user);

        $attendance->breaks()->create([
            'break_start' => '12:00:00',
            'break_end' => '13:00:00',
        ]);

        $application = $attendance->applications()->create([
            'user_id' => $user->id,
            'requested_clock_in' => '09:00:00',
            'requested_clock_out' => '19:00:00',
            'remarks' => '修正申請テスト',
            'status' => 'pending',
        ]);

        $this->getJson(self::ENDPOINT . '/' . $attendance->id)
            ->assertOk()
            ->assertJsonPath('data.id', $attendance->id)
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.user.name', $user->name)
            ->assertJsonCount(1, 'data.breaks')
            ->assertJsonPath('data.breaks.0.break_in', '12:00:00')
            ->assertJsonPath('data.breaks.0.break_out', '13:00:00')
            ->assertJsonCount(1, 'data.applications')
            ->assertJsonPath('data.applications.0.id', $application->id);
    }

    // ID17：存在しない勤怠は404を返す
    public function test_get_nonexistent_attendance_returns_404(): void
    {
        $this->getJson(self::ENDPOINT . '/99999')
            ->assertNotFound()
            ->assertExactJson([
                'error' => '勤怠情報が見つかりませんでした。',
            ]);
    }

    // ID18：勤怠を登録できる
    public function test_can_create_attendance_record(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $this->postJson(self::ENDPOINT, [
            'date' => '2026-12-01',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
            'comment' => '登録テスト',
        ])
            ->assertCreated()
            ->assertJsonPath('data.user_id', $user->id);

        $this->assertDatabaseHas('attendance_records', [
            'user_id' => $user->id,
            'date' => '2026-12-01',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
            'comment' => '登録テスト',
        ]);
    }

    // ID18：必須項目がない場合は422を返す
    public function test_create_returns_japanese_validation_errors(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson(self::ENDPOINT, [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['date', 'clock_in'])
            ->assertJsonPath('errors.date.0', '勤怠日は必須です。')
            ->assertJsonPath('errors.clock_in.0', '出勤時刻は必須です。');

        $this->assertDatabaseCount('attendance_records', 0);
    }

    // ID18：勤怠を更新できる
    public function test_can_update_attendance_record(): void
    {
        $user = User::factory()->create();
        $attendance = $this->createAttendance($user);

        Sanctum::actingAs($user);

        $this->putJson(self::ENDPOINT . '/' . $attendance->id, [
            'date' => '2026-12-01',
            'clock_in' => '09:00:00',
            'clock_out' => '19:00:00',
            'comment' => '更新テスト',
        ])
            ->assertOk()
            ->assertJsonPath('data.clock_out', '19:00:00')
            ->assertJsonPath('data.comment', '更新テスト');

        $this->assertDatabaseHas('attendance_records', [
            'id' => $attendance->id,
            'clock_out' => '19:00:00',
            'comment' => '更新テスト',
        ]);
    }

    // ID18：存在しない勤怠の更新は404を返す
    public function test_update_nonexistent_attendance_returns_404(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->putJson(self::ENDPOINT . '/99999', [
            'comment' => '更新テスト',
        ])->assertNotFound();
    }

    // ID18：勤怠を削除できる
    public function test_can_delete_attendance_record(): void
    {
        $user = User::factory()->create();
        $attendance = $this->createAttendance($user);

        Sanctum::actingAs($user);

        $this->deleteJson(self::ENDPOINT . '/' . $attendance->id)
            ->assertNoContent();

        $this->assertDatabaseMissing('attendance_records', [
            'id' => $attendance->id,
        ]);
    }

    // ID18：存在しない勤怠の削除は404を返す
    public function test_delete_nonexistent_attendance_returns_404(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->deleteJson(self::ENDPOINT . '/99999')
            ->assertNotFound();
    }

    // ID19：未認証ユーザーは書き込み操作ができない
    public function test_guest_cannot_write_attendance_records(): void
    {
        $user = User::factory()->create();
        $attendance = $this->createAttendance($user);

        $this->postJson(self::ENDPOINT, [])
            ->assertUnauthorized()
            ->assertExactJson([
                'message' => 'Unauthenticated.',
            ]);

        $this->putJson(self::ENDPOINT . '/' . $attendance->id, [
            'comment' => '未認証テスト',
        ])
            ->assertUnauthorized()
            ->assertExactJson([
                'message' => 'Unauthenticated.',
            ]);

        $this->deleteJson(self::ENDPOINT . '/' . $attendance->id)
            ->assertUnauthorized()
            ->assertExactJson([
                'message' => 'Unauthenticated.',
            ]);

        $this->assertDatabaseHas('attendance_records', [
            'id' => $attendance->id,
            'comment' => 'テスト勤怠',
        ]);
    }

    // ID19：認証済みユーザーは自分の勤怠を更新できる
    public function test_authenticated_user_can_update_own_attendance(): void
    {
        $user = User::factory()->create();
        $attendance = $this->createAttendance($user);

        Sanctum::actingAs($user);

        $this->putJson(self::ENDPOINT . '/' . $attendance->id, [
            'comment' => '本人による更新',
        ])->assertOk();

        $this->assertDatabaseHas('attendance_records', [
            'id' => $attendance->id,
            'comment' => '本人による更新',
        ]);
    }

    // ID19：認証済みユーザーは自分の勤怠を削除できる
    public function test_authenticated_user_can_delete_own_attendance(): void
    {
        $user = User::factory()->create();
        $attendance = $this->createAttendance($user);

        Sanctum::actingAs($user);

        $this->deleteJson(self::ENDPOINT . '/' . $attendance->id)
            ->assertNoContent();

        $this->assertDatabaseMissing('attendance_records', [
            'id' => $attendance->id,
        ]);
    }

    // ID19：他人の勤怠は更新できない
    public function test_user_cannot_update_other_users_attendance(): void
    {
        $owner = User::factory()->create();
        $attendance = $this->createAttendance($owner);

        Sanctum::actingAs(User::factory()->create());

        $this->putJson(self::ENDPOINT . '/' . $attendance->id, [
            'comment' => '他人による更新',
        ])
            ->assertForbidden()
            ->assertExactJson([
                'error' => 'この操作を実行する権限がありません。',
            ]);

        $this->assertDatabaseHas('attendance_records', [
            'id' => $attendance->id,
            'comment' => 'テスト勤怠',
        ]);
    }

    // ID19：他人の勤怠は削除できない
    public function test_user_cannot_delete_other_users_attendance(): void
    {
        $owner = User::factory()->create();
        $attendance = $this->createAttendance($owner);

        Sanctum::actingAs(User::factory()->create());

        $this->deleteJson(self::ENDPOINT . '/' . $attendance->id)
            ->assertForbidden()
            ->assertExactJson([
                'error' => 'この操作を実行する権限がありません。',
            ]);

        $this->assertDatabaseHas('attendance_records', [
            'id' => $attendance->id,
        ]);
    }
}