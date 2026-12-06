<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\IndexAttendanceRecordRequest;
use App\Http\Resources\AttendanceRecordResource;
use App\Models\Attendance;
use Carbon\Carbon;
use App\Http\Requests\Api\V1\StoreAttendanceRecordRequest;
use App\Http\Requests\Api\V1\UpdateAttendanceRecordRequest;

class AttendanceRecordController extends Controller
{
    public function index(IndexAttendanceRecordRequest $request)
    {
        $validated = $request->validated();

        $attendances = Attendance::with(['user', 'breaks'])
            ->when(
                isset($validated['user_id']),
                function ($query) use ($validated) {
                    $query->where('user_id', $validated['user_id']);
                }
            )
            ->when(
                $validated['date'] ?? null,
                function ($query, $date) {
                    $query->whereDate('work_date', $date);
                }
            )
            ->when(
                $validated['month'] ?? null,
                function ($query, $month) {
                    $start = Carbon::createFromFormat('!Y-m', $month);

                    $query->whereBetween('work_date', [
                        $start->toDateString(),
                        $start->copy()->endOfMonth()->toDateString(),
                    ]);
                }
            )
            ->latest('work_date')
            ->orderByDesc('id')
            ->paginate($validated['per_page'] ?? 20)
            ->withQueryString();

        return AttendanceRecordResource::collection($attendances);
    }

    public function show(Attendance $attendanceRecord)
    {
        $attendanceRecord->load([
            'user',
            'breaks',
            'correctionRequests',
        ]);

        return new AttendanceRecordResource($attendanceRecord);
    }

    public function store(StoreAttendanceRecordRequest $request)
    {
        $validated = $request->validated();

        $attendance = $request->user()->attendances()->create([
            'work_date' => $validated['date'],
            'clock_in' => $validated['clock_in'],
            'clock_out' => $validated['clock_out'] ?? null,
            'remarks' => $validated['comment'] ?? null,
        ]);

        $attendance->load(['user', 'breaks']);

        return (new AttendanceRecordResource($attendance))
            ->response()
            ->setStatusCode(201);
    }

    public function update(
        UpdateAttendanceRecordRequest $request,
        Attendance $attendanceRecord
    ) {
        $this->authorize('update', $attendanceRecord);

        $validated = $request->validated();

        $mapping = [
            'date' => 'work_date',
            'clock_in' => 'clock_in',
            'clock_out' => 'clock_out',
            'comment' => 'remarks',
        ];

        $attributes = [];

        foreach ($mapping as $apiKey => $dbColumn) {
            if (array_key_exists($apiKey, $validated)) {
                $attributes[$dbColumn] = $validated[$apiKey];
            }
        }

        $attendanceRecord->update($attributes);

        $attendanceRecord->load(['user', 'breaks']);

        return new AttendanceRecordResource($attendanceRecord);
    }

    public function destroy(Attendance $attendanceRecord)
    {
        $this->authorize('delete', $attendanceRecord);

        $attendanceRecord->delete();

        return response()->noContent();
    }
}