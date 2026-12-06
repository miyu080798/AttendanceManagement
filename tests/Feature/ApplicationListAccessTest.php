<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApplicationListAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    // メール認証済み一般ユーザーは一般ユーザー用画面を表示できる
    public function test_verified_staff_can_access_application_list(): void
    {
        $user = User::factory()->create([
            'admin_status' => false,
            'email_verified_at' => now(),
        ]);

        $response = $this->actingAs($user)
            ->get('/stamp_correction_request/list');

        $response->assertOk();
        $response->assertViewIs('user.user-application-list');
    }

    // 管理者はメール未認証でも管理者用画面を表示できる
    public function test_admin_can_access_application_list(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
            'email_verified_at' => null,
        ]);

        $response = $this->actingAs($admin)
            ->get('/stamp_correction_request/list');

        $response->assertOk();
        $response->assertViewIs('admin.admin-application-list');
    }

    // メール未認証の一般ユーザーはメール認証画面へ遷移する
    public function test_unverified_staff_is_redirected_to_verification(): void
    {
        $user = User::factory()->create([
            'admin_status' => false,
            'email_verified_at' => null,
        ]);

        $response = $this->actingAs($user)
            ->get('/stamp_correction_request/list');

        $response->assertRedirect(route('verification.notice'));
    }

    // 未ログインユーザーはログイン画面へ遷移する
    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get('/stamp_correction_request/list');

        $response->assertRedirect(route('login'));
    }

    // 管理者は複数ユーザーの申請を閲覧できる
    public function test_admin_can_view_all_users_applications(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $users = User::factory()->count(2)->create([
            'admin_status' => false,
        ]);

        foreach ($users as $user) {
            $attendance = AttendanceRecord::create([
                'user_id' => $user->id,
                'date' => '2026-12-01',
                'clock_in' => '09:00:00',
                'clock_out' => '18:00:00',
            ]);

            $attendance->applications()->create([
                'user_id' => $user->id,
                'requested_clock_in' => '09:15:00',
                'requested_clock_out' => '18:30:00',
                'remarks' => '修正申請の確認',
                'status' => 'pending',
            ]);
        }

        $response = $this->actingAs($admin)
            ->get('/stamp_correction_request/list');

        $response->assertOk();
        $response->assertViewIs('admin.admin-application-list');

        $response->assertViewHas('applications', function ($applications) use ($users) {
            return $applications->count() === 2
                && $applications->pluck('user_id')->sort()->values()->all()
                    === $users->pluck('id')->sort()->values()->all();
        });
    }
}