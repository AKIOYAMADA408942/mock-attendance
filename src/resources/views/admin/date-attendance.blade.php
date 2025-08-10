@extends('layouts.admin')

@section('css')
<link rel="stylesheet" href="{{ asset('css/index-attendance.css')}}">
@endsection

@section('tittle')
<title>勤怠一覧(管理者)</title>
@endsection

@section('content')
<div class="index-wrapper">
    <div class="index__inner">
        <h1 class="index__heading">{{ $search_day['date'] }}の勤怠</h1>
        <div class="form-wrapper">
            <form action="/admin/attendance/list" method="get">
                <input type="hidden" name="search_date" value="{{ $search_day['yesterday'] }}">
                <button class="last-month__button">
                    <span class="last-month__arrow">&larr;</span>
                    前日
                </button>
            </form>
            <form action="/admin/attendance/list" method="get">
                <input class="date__input" id="date" type="date" name="search_date" value="{{ $search_day['today'] }}">
                <img class="image-calendar" src="{{ asset('img/calendar.png') }}">
                <label for="date">{{ $search_day['day'] }}</label>
                <button class="search-month__button">検索</button>
            </form>
            <form action="/admin/attendance/list" method="get">
                <input type="hidden" name="search_date" value="{{ $search_day['tomorrow'] }}">
                <button class="next-month__button">翌日
                    <span class="next-month__arrow">&rarr;</span>
                </button>
            </form>
        </div>
        <div class="table-wrapper">
            <table class="index-table">
                <tr class="table-row__header">
                    <th class="table-header">名前</th>
                    <th class="table-header">出勤</th>
                    <th class="table-header">退勤</th>
                    <th class="table-header">休憩</th>
                    <th class="table-header">合計</th>
                    <th class="table-header">詳細</th>
                </tr>
                @foreach($attendances as $attendance)
                <tr class="table-row__data">
                    <td class="table-data">{{ $attendance['name'] }}</td>
                    <td class="table-data">{{ $attendance['work_start'] }}</td>
                    <td class="table-data">{{ $attendance['work_end'] }}</td>
                    <td class="table-data">{{ $attendance['resting_time'] }}</td>
                    <td class="table-data">{{ $attendance['work_time'] }}</td>
                    <td class="table-data">
                        <form action="/attendance/{{ $attendance['attendance_id'] }}" method="get">
                            <input type="hidden" name="date" value="{{ $search_day['today'] }}">
                            <input type="hidden" name="user_id" value="{{ $attendance['user_id'] }}">
                            <button class="detail__button">詳細</button>
                        </form>
                    </td>
                </tr>
                @endforeach
            </table>
        </div>
    </div>
</div>
@endsection