@extends('layouts.app')

@section('css')
<link rel="stylesheet" href="{{ asset('css/submit-attendance.css')}}">
@endsection

@section('tittle')
<title>申請一覧</title>
@endsection

@section('content')
<div class="approval-wrapper">
    <div class="approval__inner">
        <h1 class="approval__heading">申請一覧</h1>
        <div class="links-wrapper">
            <a class="link {{ empty(request('status')) ?  'current-link' : '' }}" href="/stamp_correction_request/list">承認待ち</a>
            <a class="link {{ empty(request('status')) ?  '' :'current-link' }}"  href="/stamp_correction_request/list?status=approval">承認済み</a>
        </div>
        <div class="table-wrapper">
            <table class="approval-table">
                <tr class="table-row__header">
                    <th class="table-header">状態</th>
                    <th class="table-header">名前</th>
                    <th class="table-header">対象日時</th>
                    <th class="table-header">申請理由</th>
                    <th class="table-header">申請日時</th>
                    <th class="table-header">詳細</th>
                </tr>
                @foreach($attendances as $attendance)
                <tr class="table-row__data">
                    <td class="table-data">{{ $attendance->approval_date !== null ? '承認済み' : '承認待ち' }}</td>
                    <td class="table-data">{{ Auth::user()->name }}</td>
                    <td class="table-data">{{ $attendance->new_work_date }}</td>
                    <td class="table-data">{{ $attendance->remark }}</td>
                    <td class="table-data">{{ $attendance->application_date }}</td>
                    <td class="table-data">
                        <form action="/attendance/{{ $attendance->attendance_id === null? 0 : $attendance->attendance_id }}" method="get">
                            <input type="hidden" name="date" value="{{ $attendance->new_work_date }}">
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