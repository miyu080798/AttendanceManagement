<?php

namespace App\Policies;

use App\Models\Attendance;
use App\Models\User;

class AttendanceRecordPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        if ($user->admin_status) {
            return true;
        }

        return null;
    }

    public function update(
        User $user,
        Attendance $attendanceRecord
    ): bool {
        return $user->id === $attendanceRecord->user_id;
    }

    public function delete(
        User $user,
        Attendance $attendanceRecord
    ): bool {
        return $user->id === $attendanceRecord->user_id;
    }
}