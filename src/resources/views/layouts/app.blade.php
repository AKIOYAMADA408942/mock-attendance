<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="{{ asset('css/sanitize.css') }}">
    <link rel="stylesheet" href="{{ asset('css/common.css') }}">
    @yield('css')
    @yield('tittle')
</head>
<body>
    <header class="header">
        <div class="header__inner">
            <a href="/attendance">
                <img class="header-logo" src="{{ asset('img/logo.svg') }}">
            </a>
        </div>
        <nav class="header-nav">
            @if(isset($status->user_status))
                @if($status->user_status === '退勤済')
                <a class="header-link" href="/attendance/list">今月の出勤一覧</a>
                <a class="header-link" href="/stamp_correction_request/list" >申請一覧</a>
                <form class="header-logout" action="/logout" method="post">
                    @csrf
                    <input type="submit" class="header-logout__btn" value="ログアウト"></input>
                </form>
                @else
                <a class="header-link" href="/attendance" >勤怠</a>
                <a class="header-link" href="/attendance/list">勤怠一覧</a>
                <a class="header-link" href="/stamp_correction_request/list" >申請</a>
                <form class="header-logout" action="/logout" method="post">
                    @csrf
                    <input type="submit" class="header-logout__btn" value="ログアウト"></input>
                </form>
                @endif
            @else
            <a class="header-link" href="/attendance" >勤怠</a>
            <a class="header-link" href="/attendance/list">勤怠一覧</a>
            <a class="header-link" href="/stamp_correction_request/list" >申請</a>
            <form class="header-logout" action="/logout" method="post">
                @csrf
                <input type="submit" class="header-logout__btn" value="ログアウト"></input>
            </form>
            @endif
        </nav>
    </header>
    <main>
        @yield('content')
    </main>
</body>
</html>