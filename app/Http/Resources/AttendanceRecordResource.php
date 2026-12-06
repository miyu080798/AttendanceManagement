<?php

namespace App\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttendanceRecordResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        // 詳細取得時のレスポンス
        if ($this->resource->relationLoaded('correctionRequests')) {
            return [
                'id' => $this->id,
                'user' => new UserResource(
                    $this->whenLoaded('user')
                ),
                'date' => $this->work_date,
                'clock_in' => $this->clock_in,
                'clock_out' => $this->clock_out,
                'breaks' => AttendanceBreakResource::collection(
                    $this->whenLoaded('breaks')
                ),
                'applications' => ApplicationResource::collection(
                    $this->whenLoaded('correctionRequests')
                ),
                'comment' => $this->remarks,
            ];
        }

        // 一覧取得時の勤務時間・休憩時間の計算
        $breakMinutes = 0;

        foreach ($this->breaks as $break) {
            if ($break->break_start && $break->break_end) {
                $breakMinutes += (int) Carbon::parse($break->break_start)
                    ->diffInMinutes(Carbon::parse($break->break_end));
            }
        }

        $workMinutes = null;

        if ($this->clock_in && $this->clock_out) {
            $workMinutes = max(
                0,
                (int) Carbon::parse($this->clock_in)
                    ->diffInMinutes(Carbon::parse($this->clock_out))
                    - $breakMinutes
            );
        }

        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'user_name' => $this->whenLoaded(
                'user',
                fn () => $this->user->name
            ),
            'date' => $this->work_date,
            'clock_in' => $this->clock_in,
            'clock_out' => $this->clock_out,
            'total_time' => $workMinutes !== null
                ? $this->formatMinutes($workMinutes)
                : null,
            'total_break_time' => $this->formatMinutes($breakMinutes),
            'comment' => $this->remarks,
        ];
    }

    private function formatMinutes(int $minutes): string
    {
        return sprintf(
            '%02d:%02d',
            intdiv($minutes, 60),
            $minutes % 60
        );
    }
}