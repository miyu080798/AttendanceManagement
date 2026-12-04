@extends('layouts.app')

@section('css')
@vite('resources/css/user/user-attendance-list.css')
<style>
    .previous-month::before,
    .next-month::after {
        background-image: url('{{ asset('images/arrow.png') }}');
    }

    .current-month::before {
        background-image: url('{{ asset('images/calender.png') }}');
    }
</style>
@endsection

@section('content')
<div class="attendance-list__content">
    <div class="content__header">
        <h1 class="content__header--item">勤怠一覧</h1>
    </div>

    <div class="content__menu">
        <a class="previous-month" href="?date={{ $previousMonth }}">前月</a>
        <p class="current-month">{{ $date->format('Y/m') }}</p>
        <a class="next-month" href="?date={{ $nextMonth }}">翌月</a>
    </div>

    <table class="table">
        <thead>
            <tr class="table__row">
                <th class="table__header">
                    <p class="table__header--item">日付</p>
                </th>
                <th class="table__header">
                    <p class="table__header--item">出勤</p>
                </th>
                <th class="table__header">
                    <p class="table__header--item">退勤</p>
                </th>
                <th class="table__header">
                    <p class="table__header--item">休憩</p>
                </th>
                <th class="table__header">
                    <p class="table__header--item">合計</p>
                </th>
                <th class="table__header">
                    <p class="table__header--item">詳細</p>
                </th>
            </tr>
        </thead>

        <tbody>
            @foreach ($formattedAttendanceRecords as $record)
                @php
                    $attendance = $record['attendance'];
                @endphp

                <tr class="table__row">
                    <td class="table__description">
                        <p class="table__description--item">
                            {{ $record['date'] }}
                        </p>
                    </td>

                    <td class="table__description">
                        <p class="table__description--item">
                            {{ $attendance?->clock_in ? \Carbon\Carbon::parse($attendance->clock_in)->format('H:i') : '' }}
                        </p>
                    </td>

                    <td class="table__description">
                        <p class="table__description--item">
                            {{ $attendance?->clock_out ? \Carbon\Carbon::parse($attendance->clock_out)->format('H:i') : '' }}
                        </p>
                    </td>

                    <td class="table__description">
                        <p class="table__description--item">
                            {{ $attendance?->formatted_break_time ?? '' }}
                        </p>
                    </td>

                    <td class="table__description">
                        <p class="table__description--item">
                            {{ $attendance?->formatted_work_time ?? '' }}
                        </p>
                    </td>

                    <td class="table__description">
                        @if ($attendance)
                            <a class="table__item--detail-link"
                                href="{{ url('/attendance/detail/' . $attendance->id) }}">
                                詳細
                            </a>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection