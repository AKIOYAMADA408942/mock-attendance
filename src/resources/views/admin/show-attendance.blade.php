@extends('layouts.admin')

@section('css')
<link rel="stylesheet" href="{{ asset('css/show-attendance.css')}}">
@endsection

@section('tittle')
<title>勤怠詳細(管理者)</title>
@endsection

@section('content')
<div class="show-wrapper">
    <div class="show-inner">
        <h1 class="show__heading">勤怠詳細</h1>
        <form class="show-form" action="/attendance/admin/{{ $attendance['id'] }}" method="post">
            @csrf
            <div class="table-wrapper">
                <table class="show-table">
                    <tr class="table-row">
                        <th class="table-head">名前</th>
                        <td class="table-data__name">{{ $user->name }}</td>
                        <input type="hidden" name="user_id" value="{{ $user->id }}">
                    </tr>
                    <tr class="table-row">
                        <th class="table-head">日付</th>
                        <td class="table-data__year">{{ $attendance['year'] }}</td>
                        <td class="table-data__date">{{ $attendance['date'] }}</td>
                        <input type="hidden" name="date" value="{{ request('date') }}">
                    </tr>
                    <tr class="table-row">
                        <th class="table-head">出勤・退勤</th>
                        <td class="table-data">
                            <input class="data__input" type="text" name="work_start" value="{{ old('work_start',$attendance['work_start']) }}">
                            <span class="table-data__tilda">~ </span>
                        </td>
                        <td class="table-data__last">
                            <input class="data__input" type="text" name="work_end" value="{{ old('work_end',$attendance['work_end']) }}">
                        </td>
                    </tr>
                    @if($errors->has('work_start') || $errors->has('work_end'))
                        <tr class="table-row__error">
                            <td class="table-data__error" colspan="3">{{ $errors->has('work_start') ? $errors->first('work_start') : $errors->first('work_end') }}</td>
                        </tr>
                    @endif
                    @if(isset($rests))
                        @foreach($rests as $rest)
                            @php
                                $start_name = 'rests.' .$rest['count'] .'.resting_start';
                                $end_name ='rests.' .$rest['count'] .'.resting_end';
                            @endphp
                            <tr class="table-row">
                                <input type="hidden" name="rests[{{ $rest['count'] }}][id]" value="{{ $rest['id'] }}">
                                <th class="table-head">休憩{{ $rest['count'] === 1? null : $rest['count'], }}</th>
                                <td class="table-data">
                                    <input class="data__input" type="text" name="rests[{{  $rest['count'] }}][resting_start]" value="{{ old($start_name, $rest['resting_start']) }}">
                                <span class="table-data__tilda">~</span>
                                </td>
                                <td class="table-data__last">
                                    <input class="data__input" type="text" name="rests[{{ $rest['count'] }}][resting_end]" value="{{ old($end_name, $rest['resting_end']) }}">
                                </td>
                            </tr>
                            @if($errors->has($start_name) || $errors->has($end_name) )
                            <tr class="table-row__error">
                                <td class="table-data__error" colspan="3">{{ $errors->has($start_name) ? $errors->first($start_name) : $errors->first($end_name) }}</td>
                            </tr>
                            @endif
                        @endforeach
                    @endif
                    <tr class="table-row">
                        <th class="table-head">休憩{{ $count }}</th>
                        <td class="table-data">
                            <input class="data__input" type="text" name="new_rest[resting_start]" value="{{ old('new_rest.resting_start') }}">
                            <span class="table-data__tilda">~</span>
                        </td>
                        <td class="table-data__last">
                            <input class="data__input" type="text" name="new_rest[resting_end]" value="{{ old('new_rest.resting_end') }}">
                        </td>
                    </tr>
                     @if($errors->has('new_rest.resting_start') || $errors->has('new_rest.resting_end') )
                    <tr class="table-row__error">
                        <td class="table-data__error" colspan="3">{{ $errors->has('new_rest.resting_start') ? $errors->first('new_rest.resting_start') : $errors->first('new_rest.resting_end') }}</td>
                    </tr>
                    @endif
                    <tr class="table-row">
                        <th class="table-head">備考</th>
                        <td colspan="2" class="table-data__textarea">
                            <textarea class="form-textarea" type="textarea" name="remark">{{ old('remark',$attendance['remark']) }}</textarea>
                        </td>
                    </tr>
                    @error('remark')
                    <tr class="table-row__error">
                        <td  colspan="3" class="table-data__error">{{ $message }}</td>
                    </tr>
                    @enderror
                </table>
            </div>
            <input type="hidden" name="attendance_id" value="{{ $attendance['id'] }}">
            <div class="button-inner">
                <button class="require__button">修正</button>
            </div>
        </form>
    </div>
</div>
@endsection