<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use App\Models\AttendanceRecord;
use App\Models\StampCorrectionRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class AttendanceCorrectionRequest extends FormRequest
{
    /**
     * リクエストの実行を許可する
     */
    public function authorize(): bool
    {
        // 自分の勤怠データだけを対象にする
        $attendance = AttendanceRecord::where('user_id', $this->user()->id)
            ->findOrFail($this->route('id'));

        // 承認待ちの修正申請が存在するか確認
        $hasPendingRequest = StampCorrectionRequest::where('attendance_id', $attendance->id)
            ->where('user_id', $this->user()->id)
            ->where('status', 'pending')
            ->exists();

        if ($hasPendingRequest) {
            throw new HttpResponseException(
                redirect('/attendance/detail/' . $attendance->id)
                    ->with('error', '承認待ちのため修正はできません。')
            );
        }

        return true;
    }

    /**
     * バリデーションルールを定義する
     */
    public function rules(): array
    {
        return [
            'clock_in' => ['required', 'date_format:H:i'],
            'clock_out' => ['required', 'date_format:H:i', 'after:clock_in'],
            'remarks' => ['required', 'string', 'max:255'],
            'breaks' => ['sometimes', 'array'],
            'breaks.*.break_start' => ['required', 'date_format:H:i'],
            'breaks.*.break_end' => ['required', 'date_format:H:i'],
            'new_break' => ['sometimes', 'array'],
            'new_break.break_start' => [
                'nullable',
                'required_with:new_break.break_end',
                'date_format:H:i',
            ],
            'new_break.break_end' => [
                'nullable',
                'required_with:new_break.break_start',
                'date_format:H:i',
            ],
        ];
    }

    /**
     * バリデーションエラーメッセージを定義する
     */
    public function messages(): array
    {
        return [
            'clock_out.after' => '出勤時間もしくは退勤時間が不適切な値です',
            'remarks.required' => '備考を記入してください',
            'remarks.max' => '備考は255文字以内で入力してください',
        ];
    }

    /**
     * 休憩時刻と勤務時間の整合性を確認する
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {

            // 基本バリデーションでエラーがある場合は処理しない
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $validated = $validator->validated();

            // 既存休憩の時刻チェック
            foreach ($validated['breaks'] ?? [] as $break) {

                // 休憩開始時刻が勤務時間外の場合
                if (
                    $break['break_start'] < $validated['clock_in'] ||
                    $break['break_start'] > $validated['clock_out']
                ) {
                    $validator->errors()->add(
                        'breaks',
                        '休憩時間が不適切な値です'
                    );

                    return;
                }

                // 休憩終了時刻が退勤時刻より後の場合
                if ($break['break_end'] > $validated['clock_out']) {
                    $validator->errors()->add(
                        'breaks',
                        '休憩時間もしくは退勤時間が不適切な値です'
                    );

                    return;
                }

                // 休憩開始・終了時刻の前後関係が不正な場合
                if ($break['break_start'] >= $break['break_end']) {
                    $validator->errors()->add(
                        'breaks',
                        '休憩時間が不適切な値です'
                    );

                    return;
                }
            }

            // 追加休憩の時刻チェック
            $newBreak = $validated['new_break'] ?? [];

            if (
                !empty($newBreak['break_start']) &&
                !empty($newBreak['break_end'])
            ) {
                // 休憩開始時刻が勤務時間外の場合
                if (
                    $newBreak['break_start'] < $validated['clock_in'] ||
                    $newBreak['break_start'] > $validated['clock_out']
                ) {
                    $validator->errors()->add(
                        'new_break.break_start',
                        '休憩時間が不適切な値です'
                    );

                    return;
                }

                // 休憩終了時刻が退勤時刻より後の場合
                if ($newBreak['break_end'] > $validated['clock_out']) {
                    $validator->errors()->add(
                        'new_break.break_end',
                        '休憩時間もしくは退勤時間が不適切な値です'
                    );

                    return;
                }

                // 休憩開始・終了時刻の前後関係が不正な場合
                if ($newBreak['break_start'] >= $newBreak['break_end']) {
                    $validator->errors()->add(
                        'new_break.break_start',
                        '休憩時間が不適切な値です'
                    );
                }
            }
        });
    }
}