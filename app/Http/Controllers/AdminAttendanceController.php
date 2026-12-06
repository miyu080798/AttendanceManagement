<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use Symfony\Component\HttpFoundation\StreamedResponse;
use App\Http\Requests\AdminAttendanceUpdateRequest;

class AdminAttendanceController extends Controller
{
    public function index(Request $request)
    {
        // 表示対象の日付を検証
        $request->validate([
            'date' => 'nullable|date_format:Y-m-d',
        ]);

        $date = Carbon::parse(
            $request->input('date') ?? Carbon::today()->toDateString()
        );

        $attendanceRecords = AttendanceRecord::with(['user', 'breaks'])
            ->whereDate('date', $date->toDateString())
            ->orderBy('clock_in')
            ->get();

        return view('admin.admin-attendance-list', [
            'date' => $date,
            'previousDay' => $date->copy()->subDay()->format('Y-m-d'),
            'nextDay' => $date->copy()->addDay()->format('Y-m-d'),
            'attendanceRecords' => $attendanceRecords,
        ]);
    }

    public function show($id)
    {
        $attendance = AttendanceRecord::with(['user', 'breaks'])
            ->findOrFail($id);

        // 承認待ちの修正申請が存在するか確認
        $pendingApplication = $attendance->applications()
            ->where('status', 'pending')
            ->exists();

        return view('admin.admin-detail', [
            'attendance' => $attendance,
            'user' => $attendance->user,
            'pendingApplication' => $pendingApplication,
        ]);
    }

    public function update(AdminAttendanceUpdateRequest $request, $id)
    {
        // 修正対象の勤怠データを取得
        $attendance = AttendanceRecord::with('breaks')->findOrFail($id);

        // バリデーション済みのデータを取得
        $validated = $request->validated();

        // 修正対象の勤怠に紐づく休憩IDを取得
        $validBreakIds = $attendance->breaks->pluck('id')->map(
            fn ($id) => (string) $id
        )->all();

        // 不正な休憩IDが送信されていないか確認
        foreach ($validated['breaks'] ?? [] as $breakId => $break) {
            if (!in_array((string) $breakId, $validBreakIds, true)) {
                abort(422, '不正な休憩データです');
            }
        }

        DB::transaction(function () use ($attendance, $validated) {

            // 出勤・退勤時間と備考を更新
            $attendance->update([
                'clock_in' => $validated['clock_in'],
                'clock_out' => $validated['clock_out'],
                'comment' => $validated['remarks'],
            ]);

            // 既存の休憩時間を更新
            foreach ($validated['breaks'] ?? [] as $breakId => $break) {
                $attendance->breaks()
                    ->whereKey($breakId)
                    ->update([
                        'break_start' => $break['break_start'],
                        'break_end' => $break['break_end'],
                    ]);
            }

            // 追加休憩の入力内容を取得
            $newBreak = $validated['new_break'] ?? [];

            // 追加休憩が入力されている場合は新規登録
            if (
                !empty($newBreak['break_start']) &&
                !empty($newBreak['break_end'])
            ) {
                $attendance->breaks()->create([
                    'break_start' => $newBreak['break_start'],
                    'break_end' => $newBreak['break_end'],
                ]);
            }
        });

        return redirect()->route('admin.attendance.detail', $attendance->id)
            ->with('success', '勤怠情報を修正しました。');
    }

    public function staffList()
    {
        $users = User::where('admin_status', false)
            ->orderBy('id')
            ->get();

        return view('admin.staff-list', compact('users'));
    }

    public function staffAttendance(Request $request, $id)
    {
        // 対象スタッフを取得
        $user = User::where('admin_status', false)->findOrFail($id);

        // 表示対象の年月を検証
        $request->validate([
            'date' => 'nullable|date_format:Y-m',
        ]);

        $date = Carbon::parse(
            $request->input('date') ?? Carbon::today()->format('Y-m')
        )->startOfMonth();

        // 対象月の勤怠データを取得
        $attendances = AttendanceRecord::with('breaks')
            ->where('user_id', $user->id)
            ->whereYear('date', $date->year)
            ->whereMonth('date', $date->month)
            ->orderBy('date')
            ->get();

        // 勤怠データを日付ごとに取得できるようにする
        $attendanceByDate = $attendances->keyBy(function ($attendance) {
            return Carbon::parse($attendance->date)->format('Y-m-d');
        });

        // 対象月の全日付分の表示用データを生成
        $formattedAttendanceRecords = [];

        for ($day = 1; $day <= $date->daysInMonth; $day++) {
            $currentDate = $date->copy()->day($day);

            $attendance = $attendanceByDate->get(
                $currentDate->format('Y-m-d')
            );

            // 勤怠記録がない場合
            if (!$attendance) {
                $formattedAttendanceRecords[] = [
                    'id' => null,
                    'date' => $currentDate->isoFormat('MM/DD(ddd)'),
                    'clock_in' => '',
                    'clock_out' => '',
                    'total_break_time' => '',
                    'total_time' => '',
                ];

                continue;
            }

            // 休憩合計時間の計算
            $breakMinutes = $attendance->breaks->sum(function ($break) {
                return $break->break_end
                    ? (int) Carbon::parse($break->break_start)
                        ->diffInMinutes(Carbon::parse($break->break_end))
                    : 0;
            });

            // 勤務合計時間の計算
            $workMinutes = null;

            if ($attendance->clock_in && $attendance->clock_out) {
                $workMinutes = max(
                    0,
                    (int) Carbon::parse($attendance->clock_in)
                        ->diffInMinutes(Carbon::parse($attendance->clock_out))
                        - $breakMinutes
                );
            }

            // 勤怠記録がある場合
            $formattedAttendanceRecords[] = [
                'id' => $attendance->id,
                'date' => $currentDate->isoFormat('MM/DD(ddd)'),
                'clock_in' => $attendance->clock_in
                    ? Carbon::parse($attendance->clock_in)->format('H:i') : '',
                'clock_out' => $attendance->clock_out
                    ? Carbon::parse($attendance->clock_out)->format('H:i') : '',
                'total_break_time' => sprintf(
                    '%d:%02d',
                    intdiv($breakMinutes, 60),
                    $breakMinutes % 60
                ),
                'total_time' => $workMinutes !== null
                    ? sprintf(
                        '%d:%02d',
                        intdiv($workMinutes, 60),
                        $workMinutes % 60
                    ) : '',
            ];
        }

        return view('admin.staff-attendance-list', [
            'user' => $user,
            'date' => $date,
            'previousMonth' => $date->copy()->subMonth()->format('Y-m'),
            'nextMonth' => $date->copy()->addMonth()->format('Y-m'),
            'formattedAttendanceRecords' => $formattedAttendanceRecords,
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'year_month' => ['required', 'date_format:Y-m'],
        ]);

        $user = User::where('admin_status', false)
            ->findOrFail($validated['user_id']);

        $date = Carbon::createFromFormat('!Y-m', $validated['year_month']);

        $attendances = AttendanceRecord::with('breaks')
            ->where('user_id', $user->id)
            ->whereYear('date', $date->year)
            ->whereMonth('date', $date->month)
            ->orderBy('date')
            ->get();

        $filename = 'attendance_' . $user->id . '_'
        .   $date->format('Y-m') . '.csv';

        return response()->streamDownload(function () use ($attendances) {
            $output = fopen('php://output', 'w');

            // Excelで日本語が文字化けしないようにBOMを付ける
            fwrite($output, "\xEF\xBB\xBF");

            fputcsv($output, ['日付', '出勤', '退勤', '休憩', '合計'], ',', '"', '');

            foreach ($attendances as $attendance) {
                $breakMinutes = $attendance->breaks->sum(function ($break) {
                    return $break->break_end
                        ? (int) Carbon::parse($break->break_start)
                            ->diffInMinutes(Carbon::parse($break->break_end))
                        : 0;
                });

                $workMinutes = null;

                if ($attendance->clock_in && $attendance->clock_out) {
                    $workMinutes = max(
                        0,
                        (int) Carbon::parse($attendance->clock_in)
                            ->diffInMinutes(Carbon::parse($attendance->clock_out))
                            - $breakMinutes
                    );
                }

                fputcsv($output, [
                    Carbon::parse($attendance->date)->format('Y/m/d'),
                    $attendance->clock_in
                        ? Carbon::parse($attendance->clock_in)->format('H:i') : '',
                    $attendance->clock_out
                        ? Carbon::parse($attendance->clock_out)->format('H:i') : '',
                    sprintf('%02d:%02d', intdiv($breakMinutes, 60), $breakMinutes % 60),
                    $workMinutes !== null
                        ? sprintf('%02d:%02d', intdiv($workMinutes, 60), $workMinutes % 60)
                        : '',
                ], ',', '"', '');
            }

            fclose($output);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

}
