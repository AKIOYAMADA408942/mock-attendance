@extends('layouts.app')

@section('css')
<link rel="stylesheet" href="{{ asset('css/attendance.css')}}">
@endsection

@section('tittle')
<title>打刻 勤怠</title>
@endsection

@section('content')
<div class="attendance-wrapper">
    <p class="attendance-status"> {{ $status->user_status }}</p>
    <h2 class="attendance-date"> {{ $date->isoFormat('Y年M月D日(dd)') }}</h2>
    <h3 class="attendance-time">{{ $date->format('H:i') }}</h3>
    <div class="form-wrapper">
        @if($status->user_status === '勤務外')
        <form action="/work_start" method="post">
            @csrf
            <button class="work-start__button">出勤</button>
        </form>
        @endif
        @if($status->user_status === '出勤中')
        <form action="/work_end" method="post">
            @csrf
            <button class="work-end__button">退勤</button>
        </form>
        <form action="/rest_start" method="post">
            @csrf
            <button class="rest-start__button">休憩入</button>
        </form>
        @endif
        @if($status->user_status === '休憩中')
        <form action="/rest_end" method="post">
            @csrf
            <button class="rest-end__button">休憩戻</button>
        </form>
        @endif
    </div>
    @if($status->user_status === '退勤済')
    <p class="greeting">お疲れ様でした。</p>
    @endif
</div>
@endsection