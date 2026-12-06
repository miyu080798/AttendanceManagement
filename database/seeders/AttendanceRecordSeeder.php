<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AttendanceRecordSeeder extends Seeder
{
    public function run(): void
    {
        // 一般ユーザーを取得
        $users = User::where('admin_status', false)->get();

        foreach ($users as $user) {
            $date = now()->startOfDay()->subDay();
            $count = 0;

            // 過去20平日分の勤怠を登録
            while ($count < 20) {
                if ($date->isWeekday()) {
                    $attendance = $user->attendanceRecords()->create([
                        'date' => $date->toDateString(),
                        'clock_in' => '09:00:00',
                        'clock_out' => '18:00:00',
                        'comment' => null,
                    ]);

                    // 休憩データを登録
                    $attendance->breaks()->create([
                        'break_start' => '12:00:00',
                        'break_end' => '13:00:00',
                    ]);

                    $count++;
                }

                $date->subDay();
            }
        }
    }
}