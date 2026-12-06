<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\AttendanceRecord;
use App\Models\AttendanceBreak;
use App\Models\StampCorrectionRequest;
use Illuminate\Support\Facades\DB;
use App\Http\Requests\AttendanceCorrectionRequest;

class AttendanceController extends Controller
{
    public function index()
    {
        // 既存の勤怠登録画面の処理
        $user = auth()->user();

        $today = now()->toDateString();

        $attendance = AttendanceRecord::where('user_id', $user->id)
            ->where('date', $today)
            ->first();

        if (!$attendance) {
            $user->attendance_status = '勤務外';
        } elseif ($attendance->clock_out) {
            $user->attendance_status = '退勤済';
        } else {
            $activeBreak = AttendanceBreak::where('attendance_id', $attendance->id)
                ->whereNull('break_end')
                ->first();

            if ($activeBreak) {
                $user->attendance_status = '休憩中';
            } else {
                $user->attendance_status = '出勤中';
            }
        }

        $now = \Carbon\Carbon::now();

        return view('user.attendance-register', [
            'user' => $user,
            'formattedDate' => $now->isoFormat('YYYY年M月D日(ddd)'),
            'formattedTime' => $now->format('H:i'),
        ]);
    }

    public function store(Request $request)
    {
        // 既存の打刻処理
        $action = $request->input('action');

        if ($action === 'clock_in') {
            // 出勤登録処理
            $user = $request->user();
            $today = now()->toDateString();
            $now = now()->format('H:i:s');

            $attendance = AttendanceRecord::where('user_id', $user->id)
                ->where('date', $today)
                ->first();

            if (!$attendance) {
                AttendanceRecord::create([
                    'user_id' => $user->id,
                    'date' => $today,
                    'clock_in' => $now,
                ]);
            }
        }

        elseif ($action === 'break_in') {
            // 休憩開始処理
            $user = $request->user();
            $today = now()->toDateString();

            $attendance = AttendanceRecord::where('user_id', $user->id)
                ->where('date', $today)
                ->first();

            if ($attendance && !$attendance->clock_out) {
                $activeBreak = AttendanceBreak::where('attendance_id', $attendance->id)
                    ->whereNull('break_end')
                    ->first();

                if (!$activeBreak) {
                    AttendanceBreak::create([
                        'attendance_id' => $attendance->id,
                        'break_start' => now()->format('H:i:s'),
                    ]);
                }
            }
        }

        elseif ($action === 'break_out') {
            // 休憩終了処理
            $user = $request->user();
            $today = now()->toDateString();

            $attendance = AttendanceRecord::where('user_id', $user->id)
                ->where('date', $today)
                ->first();

            if ($attendance && !$attendance->clock_out) {
                $activeBreak = AttendanceBreak::where('attendance_id', $attendance->id)
                    ->whereNull('break_end')
                    ->first();

                if ($activeBreak) {
                    $activeBreak->update([
                        'break_end' => now()->format('H:i:s'),
                    ]);
                }
            }
        }

        elseif ($action === 'clock_out') {
            // 退勤登録処理
            $user = $request->user();
            $today = now()->toDateString();

            $attendance = AttendanceRecord::where('user_id', $user->id)
                ->where('date', $today)
                ->first();

            if ($attendance && !$attendance->clock_out) {
                $activeBreak = AttendanceBreak::where('attendance_id', $attendance->id)
                    ->whereNull('break_end')
                    ->first();

                if (!$activeBreak) {
                    $attendance->update([
                        'clock_out' => now()->format('H:i:s'),
                    ]);
                }
            }
        }

        return redirect('/attendance');
    }

    public function list(Request $request)
    {
        // 勤怠一覧の処理
        $user = auth()->user();

        // 表示対象の年月を取得
        $request->validate([
            'date' => 'nullable|date_format:Y-m',
        ]);

        $date = \Carbon\Carbon::parse(
            $request->input('date') ?? now()->format('Y-m')
        )->startOfMonth();

        // 前月・翌月の年月を取得
        $previousMonth = $date->copy()->subMonth()->format('Y-m');
        $nextMonth = $date->copy()->addMonth()->format('Y-m');

        // 表示対象月の勤怠を取得
        $attendances = AttendanceRecord::with('breaks')
            ->where('user_id', $user->id)
            ->whereYear('date', $date->year)
            ->whereMonth('date', $date->month)
            ->orderBy('date', 'asc')
            ->get();

        foreach ($attendances as $attendance) {
            $totalBreakMinutes = 0;

            foreach ($attendance->breaks as $break) {
                if ($break->break_end) {
                    $start = \Carbon\Carbon::parse($break->break_start);
                    $end = \Carbon\Carbon::parse($break->break_end);

                    $totalBreakMinutes += $start->diffInMinutes($end);
                }
            }

            $attendance->total_break_minutes = $totalBreakMinutes;
            $hours = intdiv($totalBreakMinutes, 60);
            $minutes = $totalBreakMinutes % 60;

            $attendance->formatted_break_time = sprintf('%d:%02d', $hours, $minutes);

            if ($attendance->clock_in && $attendance->clock_out) {
                // 勤務合計時間の計算処理
                $clockIn = \Carbon\Carbon::parse($attendance->clock_in);
                $clockOut = \Carbon\Carbon::parse($attendance->clock_out);

                $totalWorkMinutes = $clockIn->diffInMinutes($clockOut);
                $totalWorkMinutes = max(0, (int) $totalWorkMinutes - $totalBreakMinutes);

                $workHours = intdiv($totalWorkMinutes, 60);
                $workMinutes = $totalWorkMinutes % 60;

                $attendance->formatted_work_time = sprintf('%d:%02d', $workHours, $workMinutes);
            }
        }

        // 勤怠データを日付ごとに取得できるようにする
        $attendanceByDate = $attendances->keyBy(function ($attendance) {
            return \Carbon\Carbon::parse($attendance->date)
                ->format('Y-m-d');
        });

        // 対象月の全日付分の表示用データを生成
        $formattedAttendanceRecords = [];

        for ($day = 1; $day <= $date->daysInMonth; $day++) {
            $currentDate = $date->copy()->day($day);

            $attendance = $attendanceByDate->get(
                $currentDate->format('Y-m-d')
            );

            $formattedAttendanceRecords[] = [
                'date' => $currentDate->isoFormat('MM/DD(ddd)'),
                'attendance' => $attendance,
            ];
        }

        return view('user.attendance-list', [
            'attendances' => $attendances,
            'formattedAttendanceRecords' => $formattedAttendanceRecords,
            'date' => $date,
            'previousMonth' => $previousMonth,
            'nextMonth' => $nextMonth,
        ]);
    }

    public function show($id)
    {
        // 勤怠詳細画面の処理
        $user = auth()->user();

        $attendance = AttendanceRecord::with('breaks')
            ->where('id', $id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        $pendingApplication = StampCorrectionRequest::where('attendance_id', $attendance->id)
            ->where('user_id', $user->id)
            ->where('status', 'pending')
            ->exists();

        return view('user.attendance-detail', [
            'attendance' => $attendance,
            'user' => $user,
            'pendingApplication' => $pendingApplication,
        ]);
    }

    public function storeCorrectionRequest(AttendanceCorrectionRequest $request, $id)
    {
        // 自分の勤怠データだけを対象にする
        $attendance = AttendanceRecord::with('breaks')
            ->where('user_id', $request->user()->id)
            ->findOrFail($id);

        // FormRequestで検証済みのデータを取得
        $validated = $request->validated();

        // 追加休憩のデータを取得
        $newBreak = $validated['new_break'] ?? [];

        // 元の勤怠に存在する休憩IDか確認
        $validBreakIds = $attendance->breaks->pluck('id')->map(fn ($id) => (string) $id)->all();

        foreach (array_keys($validated['breaks'] ?? []) as $breakId) {
            if (!in_array((string) $breakId, $validBreakIds, true)) {
                abort(422, '不正な休憩データです');
            }
        }

        // 修正申請と休憩明細をまとめて保存
        DB::transaction(function () use ($request, $attendance, $validated, $newBreak) {
            $correction = StampCorrectionRequest::create([
                'user_id' => $request->user()->id,
                'attendance_id' => $attendance->id,
                'requested_clock_in' => $validated['clock_in'],
                'requested_clock_out' => $validated['clock_out'],
                'remarks' => $validated['remarks'],
                'status' => 'pending',
            ]);

            // 既存休憩の申請データを保存
            foreach ($validated['breaks'] ?? [] as $breakId => $break) {
                $correction->correctionBreaks()->create([
                    'break_id' => $breakId,
                    'requested_break_start' => $break['break_start'],
                    'requested_break_end' => $break['break_end'],
                ]);
            }

            // 追加休憩の申請データを保存
            if (!empty($newBreak['break_start']) && !empty($newBreak['break_end'])) {
                $correction->correctionBreaks()->create([
                    'break_id' => null,
                    'requested_break_start' => $newBreak['break_start'],
                    'requested_break_end' => $newBreak['break_end'],
                ]);
            }
        });

        return redirect('/attendance/list')
            ->with('success', '修正申請を送信しました');
    }


    public function applicationList()
    {
        $user = auth()->user();

        $applications = StampCorrectionRequest::with('attendance')
            ->where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->get();

        $formattedApplications = $applications->map(function ($application) {
            return [
                'id' => $application->attendance_id,
                'approval_status' => $application->status === 'approved'
                    ? '承認済み'
                    : '承認待ち',
                'date' => \Carbon\Carbon::parse(
                    $application->attendance->date
                )->format('Y/m/d'),
                'comment' => $application->remarks,
                'application_date' => $application->created_at->format('Y/m/d'),
            ];
        });

        return view('user.user-application-list', [
            'formattedApplications' => $formattedApplications,
            'user' => $user,
        ]);
    }
}
