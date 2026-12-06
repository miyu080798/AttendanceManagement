
@extends('layouts.admin-app')

@section('css')
    @vite('resources/css/admin/admin-detail.css')
@endsection

@section('content')

@php
    $displayDate = $attendance->date;
    $breaks = $attendance->breaks;
    $isEditable = !$pendingApplication;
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
                    <input class="form__input {{ !$isEditable ? 'readonly' : '' }}"
                        type="time" name="clock_in"
                        value="{{ old('clock_in', $attendance->clock_in ? \Carbon\Carbon::parse($attendance->clock_in)->format('H:i') : '') }}"
                        @disabled(!$isEditable)>

                    <p>〜</p>

                    <input class="form__input {{ !$isEditable ? 'readonly' : '' }}"
                        type="time" name="clock_out"
                        value="{{ old('clock_out', $attendance->clock_out ? \Carbon\Carbon::parse($attendance->clock_out)->format('H:i') : '') }}"
                        @disabled(!$isEditable)>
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
                        <input class="form__input {{ !$isEditable ? 'readonly' : '' }}"
                            type="time"
                            name="breaks[{{ $break->id }}][break_start]"
                            value="{{ old('breaks.' . $break->id . '.break_start', $break->break_start ? \Carbon\Carbon::parse($break->break_start)->format('H:i') : '') }}"
                            @disabled(!$isEditable)>

                        <p>〜</p>

                        <input class="form__input {{ !$isEditable ? 'readonly' : '' }}"
                            type="time"
                            name="breaks[{{ $break->id }}][break_end]"
                            value="{{ old('breaks.' . $break->id . '.break_end', $break->break_end ? \Carbon\Carbon::parse($break->break_end)->format('H:i') : '') }}"
                            @disabled(!$isEditable)>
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
                    <input class="form__input {{ !$isEditable ? 'readonly' : '' }}"
                        type="time"
                        name="new_break[break_start]"
                        value="{{ old('new_break.break_start') }}"
                        @disabled(!$isEditable)>

                    <p>〜</p>

                    <input class="form__input {{ !$isEditable ? 'readonly' : '' }}"
                        type="time"
                        name="new_break[break_end]"
                        value="{{ old('new_break.break_end') }}"
                        @disabled(!$isEditable)>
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
                    <textarea class="form__textarea {{ !$isEditable ? 'readonly' : '' }}"
                        name="remarks"
                        @disabled(!$isEditable)>{{ old('remarks', $attendance->comment) }}</textarea>
                </div>
            </div>

            @error('remarks')
                <p class="error-message__item">{{ $message }}</p>
            @enderror
        </div>

        @if ($pendingApplication)
            <div class="form__button">
                <p class="readonly-message">
                    承認待ちのため修正はできません。
                </p>
            </div>
        @else
            <div class="form__button">
                <button class="form__button--submit" type="submit">修正</button>
            </div>
        @endif
    </form>
</div>
@endsection
