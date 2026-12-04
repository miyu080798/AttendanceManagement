<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AttendanceReportController extends Controller
{
    public function index(Request $request)
    {
        // ① ログインユーザー・集計期間の取得
        $user = $request->user();

        $currentMonth = now()->startOfMonth();
        $startMonth = $currentMonth->copy()->subMonths(5);
        $endMonth = $currentMonth->copy()->endOfMonth();

        // ② 過去6ヶ月分の勤怠データを取得
        $attendances = Attendance::with('breaks')
            ->where('user_id', $user->id)
            ->whereBetween('work_date', [
                $startMonth->toDateString(),
                $endMonth->toDateString(),
            ])
            ->orderBy('work_date')
            ->get();

        // ③ 集計用の初期値を設定
        $totalWorkMinutes = 0;
        $totalOvertimeMinutes = 0;
        $workedDays = 0;

        $monthlyTrend = [];

        for ($i = 0; $i < 6; $i++) {
            $month = $startMonth->copy()
                ->addMonths($i)
                ->format('Y-m');

            $monthlyTrend[$month] = [
                'month' => $month,
                'work_minutes' => 0,
                'overtime_minutes' => 0,
            ];
        }

        $anomalies = [
            'late_count' => 0,
            'early_leave_count' => 0,
            'long_work_count' => 0,
        ];

        foreach ($attendances as $attendance) {
            $month = Carbon::parse($attendance->work_date)
                ->format('Y-m');

            $isCurrentMonth = $month === $currentMonth->format('Y-m');

            // ④ 今月の遅刻・早退を判定
            if ($isCurrentMonth) {
                if (
                    $attendance->clock_in &&
                    Carbon::parse($attendance->clock_in)
                        ->gt(Carbon::parse('09:00:00'))
                ) {
                    $anomalies['late_count']++;
                }

                if (
                    $attendance->clock_out &&
                    Carbon::parse($attendance->clock_out)
                        ->lt(Carbon::parse('18:00:00'))
                ) {
                    $anomalies['early_leave_count']++;
                }
            }

            // 未退勤の勤怠は労働時間の集計対象外
            if (!$attendance->clock_in || !$attendance->clock_out) {
                continue;
            }

            // ⑤ 休憩時間の合計を計算
            $totalBreakMinutes = 0;

            foreach ($attendance->breaks as $break) {
                if ($break->break_start && $break->break_end) {
                    $start = Carbon::parse($break->break_start);
                    $end = Carbon::parse($break->break_end);

                    $totalBreakMinutes += (int) $start->diffInMinutes($end);
                }
            }

            // 実労働時間の計算
            $clockIn = Carbon::parse($attendance->clock_in);
            $clockOut = Carbon::parse($attendance->clock_out);

            $workMinutes = max(
                0,
                (int) $clockIn->diffInMinutes($clockOut)
                    - $totalBreakMinutes
            );

            // 残業時間の計算（1日8時間超）
            $overtimeMinutes = max(0, $workMinutes - 480);

            // 基本サマリー用の集計
            $totalWorkMinutes += $workMinutes;
            $totalOvertimeMinutes += $overtimeMinutes;
            $workedDays++;

            // 月次推移用の集計
            $monthlyTrend[$month]['work_minutes'] += $workMinutes;
            $monthlyTrend[$month]['overtime_minutes'] += $overtimeMinutes;

            // 今月の長時間労働を判定（10時間超）
            if ($isCurrentMonth && $workMinutes > 600) {
                $anomalies['long_work_count']++;
            }
        }

        // ⑥ 基本サマリーの作成
        $summary = [
            'total_work_minutes' => $totalWorkMinutes,
            'total_overtime_minutes' => $totalOvertimeMinutes,
            'avg_work_minutes' => $workedDays > 0
                ? intdiv($totalWorkMinutes, $workedDays)
                : 0,
        ];

        // ⑦ Bladeへデータを渡す
        return view('reports.index', [
            'summary' => $summary,
            'monthlyTrend' => array_values($monthlyTrend),
            'anomalies' => $anomalies,
        ]);
    }
}