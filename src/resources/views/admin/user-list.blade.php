@extends('layouts.admin')

@section('css')
<link rel="stylesheet" href="{{ asset('css/admin/user-list.css')}}">
@endsection

@section('tittle')
<title>スタッフ一覧(管理者)</title>
@endsection

@section('content')
<div class="user-wrapper">
    <div class="user__inner">
        <h1 class="user__heading">スタッフ一覧</h1>
        <div class="table-wrapper">
            <table class="user-table">
                <tr class="table-row__header">
                    <th class="table-header">名前</th>
                    <th class="table-header">メールアドレス</th>
                    <th class="table-header">月次勤怠</th>
                </tr>
                @foreach($users as $user)
                <tr class="table-row__data">
                    <td class="table-data">{{ $user->name }}</td>
                    <td class="table-data">{{ $user->email }}</td>
                    <td class="table-data">
                            <a class="attendance-link" href="/admin/attendance/staff/{{ $user->id }}">詳細</a>
                        </form>
                    </td>
                </tr>
                @endforeach
            </table>
        </div>
    </div>
</div>
@endsection