@extends('layouts.app')

@section('css')
@vite('resources/css/user/user-detail.css')
@endsection

@section('content')

@php
    $displayDate = $attendance->work_date;
    $breaks = $attendance->breaks;
    $isEditable = !$pendingApplication;
@endphp

<div class="detail__content">

    <div class="detail__header">
        <h1>勤怠詳細</h1>
    </div>

    <form class="form"
        action="{{ route('attendance.correction.request', $attendance->id) }}"
        method="POST">
        @csrf

        <div class="form__content">

            {{-- 名前 --}}
            <div class="form__group">
                <span class="form__header">名前</span>
                <div class="form__input-group">
                    <span>{{ $user->name }}</span>
                </div>
            </div>

            {{-- 日付 --}}
            <div class="form__group">
                <span class="form__header">日付</span>
                <div class="form__input-group">
                    <span>
                        {{ \Carbon\Carbon::parse($displayDate)->format('Y年') }}
                    </span>
                    <span>
                        {{ \Carbon\Carbon::parse($displayDate)->format('n月j日') }}
                    </span>
                </div>
            </div>

            {{-- 出勤・退勤 --}}
            <div class="form__group">
                <span class="form__header">出勤・退勤</span>

                <div class="form__input-group">
                    <input
                        class="form__input {{ !$isEditable ? 'readonly' : '' }}"
                        type="time"
                        name="clock_in"
                        value="{{ old('clock_in', $attendance->clock_in ? \Carbon\Carbon::parse($attendance->clock_in)->format('H:i') : '') }}"
                        @disabled(!$isEditable)
                    >

                    <p>～</p>

                    <input
                        class="form__input {{ !$isEditable ? 'readonly' : '' }}"
                        type="time"
                        name="clock_out"
                        value="{{ old('clock_out', $attendance->clock_out ? \Carbon\Carbon::parse($attendance->clock_out)->format('H:i') : '') }}"
                        @disabled(!$isEditable)
                    >
                </div>

                @error('clock_in')
                    <p class="error-message">{{ $message }}</p>
                @enderror

                @error('clock_out')
                    <p class="error-message">{{ $message }}</p>
                @enderror
            </div>

            {{-- 休憩 --}}
            @foreach ($breaks as $index => $break)
                <div class="form__group">
                    <span class="form__header">
                        休憩{{ $index > 0 ? $index + 1 : '' }}
                    </span>

                    <div class="form__input-group">
                        <input
                            class="form__input {{ !$isEditable ? 'readonly' : '' }}"
                            type="time"
                            name="breaks[{{ $break->id }}][break_start]"
                            value="{{ old('breaks.' . $break->id . '.break_start', \Carbon\Carbon::parse($break->break_start)->format('H:i')) }}"
                            @disabled(!$isEditable)
                        >

                        <p>～</p>

                        <input
                            class="form__input {{ !$isEditable ? 'readonly' : '' }}"
                            type="time"
                            name="breaks[{{ $break->id }}][break_end]"
                            value="{{ old('breaks.' . $break->id . '.break_end', $break->break_end ? \Carbon\Carbon::parse($break->break_end)->format('H:i') : '') }}"
                            @disabled(!$isEditable)
                        >
                    </div>

                    @error('breaks.' . $break->id . '.break_start')
                        <p class="error-message">{{ $message }}</p>
                    @enderror

                    @error('breaks.' . $break->id . '.break_end')
                        <p class="error-message">{{ $message }}</p>
                    @enderror
                </div>
            @endforeach

            {{-- 追加休憩 --}}
            <div class="form__group">
                <span class="form__header">
                    休憩{{ $breaks->count() > 0 ? $breaks->count() + 1 : '' }}
                </span>

                <div class="form__input-group">
                    <input
                        class="form__input {{ !$isEditable ? 'readonly' : '' }}"
                        type="time"
                        name="new_break[break_start]"
                        value="{{ old('new_break.break_start') }}"
                        @disabled(!$isEditable)
                    >

                    <p>～</p>

                    <input
                        class="form__input {{ !$isEditable ? 'readonly' : '' }}"
                        type="time"
                        name="new_break[break_end]"
                        value="{{ old('new_break.break_end') }}"
                        @disabled(!$isEditable)
                    >
                </div>

                @error('new_break.break_start')
                    <p class="error-message">{{ $message }}</p>
                @enderror

                @error('new_break.break_end')
                    <p class="error-message">{{ $message }}</p>
                @enderror
            </div>

            @error('breaks')
                <p class="error-message">{{ $message }}</p>
            @enderror

            {{-- 備考 --}}
            <div class="form__group">
                <label class="form__header" for="remarks">備考</label>

                <div class="form__input-group">
                    <textarea
                        class="form__textarea {{ !$isEditable ? 'readonly' : '' }}"
                        id="remarks"
                        name="remarks"
                        rows="3"
                        @disabled(!$isEditable)
                    >{{ old('remarks', $attendance->remarks) }}</textarea>
                </div>

                @error('remarks')
                    <p class="error-message">{{ $message }}</p>
                @enderror
            </div>

        </div>

        {{-- 修正ボタン・承認待ちメッセージ --}}
        @if ($pendingApplication)
            <div class="applied-form__text">
                <p class="readonly-message">
                    承認待ちのため修正はできません。
                </p>
            </div>
        @elseif ($isEditable)
            <div class="form__button">
                <button class="form__button--submit" type="submit">
                    修正
                </button>
            </div>
        @endif

        @if (session('error'))
            <p class="error-message">{{ session('error') }}</p>
        @endif

    </form>
</div>
@endsection