@extends('layouts.app')
@section('title', 'ログイン')
@section('content')
    <div class="form-page narrow">
        <h1>ログイン</h1>
        <form class="stack" method="post" action="{{ route('login') }}">
            @csrf
            <x-field name="email" label="メールアドレス" type="email" autocomplete="email" maxlength="255"/>
            <x-field name="password" label="パスワード" type="password" autocomplete="current-password"/>
            <button class="primary">ログイン</button>
        </form>
        <a class="text-link" href="{{ route('register') }}">初めての方は会員登録</a>
    </div>
@endsection
