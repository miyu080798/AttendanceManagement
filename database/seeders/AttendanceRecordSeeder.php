<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AttendanceRecordSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::all();
        $currentMonth = now()->startOfMonth();

        foreach ($users as $user) {
            if ($user->email === 'user1@example.com') {
                // 過去5ヶ月：各月15平日分の通常勤務
                for ($i = 5; $i >= 1; $i--) {
                    $date = $currentMonth->copy()->subMonths($i);
                    $count = 0;

                    while ($count < 15) {
                        if ($date->isWeekday()) {
                            $this->createAttendance(
                                $user,
                                $date->toDateString(),
                                '09:00:00',
                                '18:00:00'
                            );

                            $count++;
                        }

                        $date->addDay();
                    }
                }

                // 当月17日分の勤務パターン
                $patterns = [
                    ['09:00:00', '18:00:00', 10],
                    ['09:00:00', '20:00:00', 3],
                    ['09:30:00', '18:00:00', 2],
                    ['09:00:00', '17:00:00', 1],
                    ['08:00:00', '21:00:00', 1],
                ];

                $date = $currentMonth->copy();

                foreach ($patterns as [$clockIn, $clockOut, $days]) {
                    $count = 0;

                    while ($count < $days) {
                        if ($date->isWeekday() && !$date->isToday()) {
                            $this->createAttendance(
                                $user,
                                $date->toDateString(),
                                $clockIn,
                                $clockOut
                            );

                            $count++;
                        }

                        $date->addDay();
                    }
                }
            } else {
                // その他のユーザー：過去20平日分の通常勤務
                $date = now()->startOfDay()->subDay();
                $count = 0;

                while ($count < 20) {
                    if ($date->isWeekday()) {
                        $this->createAttendance(
                            $user,
                            $date->toDateString(),
                            '09:00:00',
                            '18:00:00'
                        );

                        $count++;
                    }

                    $date->subDay();
                }
            }
        }
    }

    private function createAttendance(
        User $user,
        string $date,
        string $clockIn,
        string $clockOut
    ): void {
        $attendance = $user->attendanceRecords()->create([
            'date' => $date,
            'clock_in' => $clockIn,
            'clock_out' => $clockOut,
            'comment' => null,
        ]);

        $attendance->breaks()->create([
            'break_start' => '12:00:00',
            'break_end' => '13:00:00',
        ]);
    }
}
