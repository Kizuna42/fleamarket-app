@extends('layouts.app')
@section('title', '会員登録')
@section('content')
    <div class="form-page narrow">
        <h1>会員登録</h1>
        <p class="note">学習用のデモです。実際の連絡先や他のサイトと同じパスワードは使わないでください。</p>
        <form class="stack" method="post" action="{{ route('register') }}">
            @csrf
            <x-field name="name" label="ユーザー名" autocomplete="nickname" maxlength="255" hint="出品やコメントで公開される名前です。"/>
            <x-field name="email" type="email" label="メールアドレス" autocomplete="email" maxlength="255"/>
            <x-field name="password" type="password" label="パスワード" hint="8文字以上" minlength="8" autocomplete="new-password"/>
            <x-field name="password_confirmation" type="password" label="パスワード（確認）" minlength="8" autocomplete="new-password"/>
            <button class="primary">登録する</button>
        </form>
        <a class="text-link" href="{{ route('login') }}">すでに登録した方はログイン</a>
    </div>
@endsection
