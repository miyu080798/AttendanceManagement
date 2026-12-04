<?php

namespace App\Http\Controllers;

use App\Models\StampCorrectionRequest;
use Illuminate\Support\Facades\DB;
use App\Models\AttendanceBreak;

class AdminApplicationController extends Controller
{
    public function index()
    {
        $applications = StampCorrectionRequest::with(['user', 'attendance'])
            ->orderBy('created_at', 'desc')
            ->get();

        return view('admin.admin-application-list', [
            'applications' => $applications,
        ]);
    }

    public function show($id)
    {
        $application = StampCorrectionRequest::with([
            'user',
            'attendance',
            'correctionBreaks',
        ])->findOrFail($id);

        return view('admin.admin-application-detail', [
            'application' => $application,
            'user' => $application->user,
        ]);
    }

    public function approve($id)
    {
        DB::transaction(function () use ($id) {
            // 同時承認を防ぐため、申請データをロックして取得
            $application = StampCorrectionRequest::with([
                'attendance',
                'correctionBreaks',
            ])->lockForUpdate()->findOrFail($id);

            // 承認待ちの申請だけ処理
            if ($application->status !== 'pending') {
                abort(409, 'この申請はすでに処理されています。');
            }

            $attendance = $application->attendance;

            // 申請された出勤・退勤時刻と備考を反映
            $attendance->update([
                'clock_in' => $application->requested_clock_in,
                'clock_out' => $application->requested_clock_out,
                'remarks' => $application->remarks,
            ]);

            // 申請された休憩時刻を反映
            foreach ($application->correctionBreaks as $correctionBreak) {
                if ($correctionBreak->break_id) {
                    // 既存の休憩を修正
                    $break = AttendanceBreak::where('attendance_id', $attendance->id)
                        ->findOrFail($correctionBreak->break_id);

                    $break->update([
                        'break_start' => $correctionBreak->requested_break_start,
                        'break_end' => $correctionBreak->requested_break_end,
                    ]);
                } else {
                    // 新しい休憩を追加
                    AttendanceBreak::create([
                        'attendance_id' => $attendance->id,
                        'break_start' => $correctionBreak->requested_break_start,
                        'break_end' => $correctionBreak->requested_break_end,
                    ]);
                }
            }

            // 申請を承認済みにする
            $application->update([
                'status' => 'approved',
            ]);
        });

        return redirect()->route('admin.application.detail', $id)
            ->with('success', '修正申請を承認しました。');
    }  

}
