
@extends('layouts.admin-app')

@section('css')
    @vite('resources/css/admin/admin-detail.css')
@endsection

@section('content')

@php
    $displayDate = $attendance->work_date;
    $breaks = $attendance->breaks;
@endphp

<div class="detail__content">
    <div class="detail__header">
        <h1 class="content__header--item">勤怠詳細</h1>
    </div>

    <form class="form" action="{{ route('admin.attendance.update', $attendance->id) }}" method="POST">
        @csrf

        <div class="form__content">
            <div class="form__group">
                <label class="form__header">名前</label>
                <div class="form__input-group">
                    <input class="form__input form__input--name"
                        type="text" value="{{ $user->name }}" readonly>
                </div>
            </div>

            <div class="form__group">
                <label class="form__header">日付</label>
                <div class="form__input-group">
                    <input class="form__input form__input--date"
                        type="text"
                        value="{{ \Carbon\Carbon::parse($displayDate)->format('Y年') }}"
                        readonly>
                    <input class="form__input form__input--date"
                        type="text"
                        value="{{ \Carbon\Carbon::parse($displayDate)->format('n月j日') }}"
                        readonly>
                </div>
            </div>

            <div class="form__group">
                <label class="form__header">出勤・退勤</label>
                <div class="form__input-group">
                    <input class="form__input" type="time" name="clock_in"
                        value="{{ old('clock_in', $attendance->clock_in ? \Carbon\Carbon::parse($attendance->clock_in)->format('H:i') : '') }}">

                    <p>〜</p>

                    <input class="form__input" type="time" name="clock_out"
                        value="{{ old('clock_out', $attendance->clock_out ? \Carbon\Carbon::parse($attendance->clock_out)->format('H:i') : '') }}">
                </div>
            </div>

            @error('clock_in')
                <p class="error-message__item">{{ $message }}</p>
            @enderror

            @error('clock_out')
                <p class="error-message__item">{{ $message }}</p>
            @enderror

            @foreach ($breaks as $index => $break)
                <div class="form__group">
                    <label class="form__header">
                        {{ $index === 0 ? '休憩' : '休憩' . ($index + 1) }}
                    </label>

                    <div class="form__input-group">
                        <input class="form__input"
                            type="time"
                            name="breaks[{{ $break->id }}][break_start]"
                            value="{{ old('breaks.' . $break->id . '.break_start', $break->break_start ? \Carbon\Carbon::parse($break->break_start)->format('H:i') : '') }}">

                        <p>〜</p>

                        <input class="form__input"
                            type="time"
                            name="breaks[{{ $break->id }}][break_end]"
                            value="{{ old('breaks.' . $break->id . '.break_end', $break->break_end ? \Carbon\Carbon::parse($break->break_end)->format('H:i') : '') }}">
                    </div>
                </div>

                @if ($loop->first)
                    @error('breaks')
                        <div class="error-message">
                            <div></div>
                            <p class="error-message__item">{{ $message }}</p>
                        </div>
                    @enderror
                @endif

                @error('breaks.' . $break->id . '.break_start')
                    <p class="error-message__item">{{ $message }}</p>
                @enderror

                @error('breaks.' . $break->id . '.break_end')
                    <p class="error-message__item">{{ $message }}</p>
                @enderror
            @endforeach

            <div class="form__group">
                <label class="form__header">
                    {{ $breaks->count() === 0 ? '休憩' : '休憩' . ($breaks->count() + 1) }}
                </label>

                <div class="form__input-group">
                    <input class="form__input"
                        type="time"
                        name="new_break[break_start]"
                        value="{{ old('new_break.break_start') }}">

                    <p>〜</p>

                    <input class="form__input"
                        type="time"
                        name="new_break[break_end]"
                        value="{{ old('new_break.break_end') }}">
                </div>
            </div>

            @error('new_break.break_start')
                <p class="error-message__item">{{ $message }}</p>
            @enderror

            @error('new_break.break_end')
                <p class="error-message__item">{{ $message }}</p>
            @enderror

            <div class="form__group">
                <label class="form__header">備考</label>
                <div class="form__input-group">
                    <textarea class="form__textarea"
                        name="remarks">{{ old('remarks', $attendance->remarks) }}</textarea>
                </div>
            </div>

            @error('remarks')
                <p class="error-message__item">{{ $message }}</p>
            @enderror
        </div>

        <div class="form__button">
            <button class="form__button--submit" type="submit">修正</button>
        </div>
    </form>
</div>
@endsection
