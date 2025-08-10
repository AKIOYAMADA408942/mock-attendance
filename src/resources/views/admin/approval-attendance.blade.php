@extends('layouts.admin')

@section('css')
<link rel="stylesheet" href="{{ asset('css/approval-attendance.css')}}">
@endsection

@section('tittle')
<title>勤怠詳細 (修正申請済み)</title>
@endsection

@section('content')
<div class="approval-wrapper">
    <div class="approval-inner">
        <h1 class="approval__heading">勤怠詳細</h1>
        <div class="table-wrapper">
            <table class="approval-table">
                <tr class="table-row">
                    <th class="table-head">名前</th>
                    <td class="table-data">{{ $attendance['user_name'] }}</td>
                </tr>
                <tr class="table-row">
                    <th class="table-head">日付</th>
                    <td class="table-data">{{ $attendance['year'] }}</td>
                    <td class="table-data__last">{{ $attendance['date'] }}</td>
                </tr>
                <tr class="table-row">
                    <th class="table-head">出勤・退勤</th>
                    <td class="table-data">{{ $attendance['work_start'] }}
                        <span class="table-data__tilda">~</span>
                    </td>
                    <td class="table-data__last">{{ $attendance['work_end'] }}</td>
                </tr>
                @if(isset($rests))
                    @foreach($rests as $rest)
                    <tr class="table-row">
                        <th class="table-head">休憩{{ $rest['count'] === 1? null : $rest['count'] }}</th>
                        <td class="table-data">{{ $rest['resting_start'] }}
                            <span class="table-data__tilda">~</span>
                        </td>
                        <td class="table-data__last">{{ $rest['resting_end'] }}</td>
                    </tr>
                    @endforeach
                @endif
                <tr class="table-row">
                    <th class="table-head">備考</th>
                    <td colspan="2" class="table-data">{{ $attendance['remark'] }}</td>
                </tr>
            </table>
        </div>
        @if($attendance['approval_date'] !== null)
        <div class="button-wrapper">
            <p class="approval"> 承認済み</p>
        </div>
        @else
        <form class="approve-form" action="/stamp_correction_request/approve/{{ $attendance['id'] }}" method="post">
            @csrf
            <button class="approve__button">承認する</button>
        </form>
        @endif
    </div>
</div>
@endsection