<?php

namespace Tests\Feature\Auth;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_staff_attendance(): void
    {
        $response = $this->get('/attendance');

        $response->assertRedirect('/login');
    }

    public function test_guest_cannot_access_staff_attendance_list(): void
    {
        $response = $this->get('/attendance/list');

        $response->assertRedirect('/login');
    }

    public function test_guest_cannot_access_admin_attendance_list(): void
    {
        $response = $this->get('/admin/attendance/list');

        $response->assertRedirect('/admin/login');
    }

    public function test_guest_cannot_access_admin_staff_list(): void
    {
        $response = $this->get('/admin/staff/list');

        $response->assertRedirect('/admin/login');
    }

    public function test_staff_cannot_access_admin_attendance_list(): void
    {
        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        $response = $this->actingAs($staff)
            ->get('/admin/attendance/list');

        $response->assertForbidden();
    }

    public function test_staff_cannot_access_admin_staff_list(): void
    {
        $staff = User::factory()->create([
            'admin_status' => false,
        ]);

        $response = $this->actingAs($staff)
            ->get('/admin/staff/list');

        $response->assertForbidden();
    }

    public function test_admin_cannot_access_staff_attendance(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $response = $this->actingAs($admin)
            ->get('/attendance');

        $response->assertForbidden();
    }

    public function test_admin_cannot_access_staff_attendance_list(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $response = $this->actingAs($admin)
            ->get('/attendance/list');

        $response->assertForbidden();
    }
}