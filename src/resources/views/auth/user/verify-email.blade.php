@extends('layouts.auth')

@section('css')
<link rel="stylesheet" href="{{ asset('css/verify.css')}}">
@endsection

@section('tittle')
<title>認証 メール確認</title>
@endsection

@section('content')
<div class="mail-wrapper">
    <p class="mail-description">登録していただいたメールアドレスに認証メールを送付しました。<br>メール認証を完了して下さい.</p>

    <a class="mail-link" href="https://mailtrap.io/ja">認証はこちらから</a>
    <form class="form-resend" action = "{{ route('verification.send')}}" method ="post">
        @csrf
        <button class="resend__button" type="submit">認証メールを再送する</button>
    </form>
</div>
@endsection