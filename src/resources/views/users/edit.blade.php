@extends('layouts.app')
@section('title', 'プロフィール設定')
@section('content')
    <div class="form-page">
        <h1>プロフィール設定</h1>
        <form class="stack" method="post" action="{{ route('users.update') }}" enctype="multipart/form-data">
            @method('PUT')
            @csrf
            <div class="person"><x-avatar :user="$user"/>{{ $user->name }}</div>
            <x-upload name="avatar" label="プロフィール画像" optional/>
            <x-field name="name" label="ユーザー名" autocomplete="nickname" maxlength="255" :value="$user->name"/>
            <h2>配送先</h2>
            <p class="note">実際の配送はありません。架空の住所を入力してください。</p>
            <x-address :user="$user"/>
            <button class="primary">プロフィールを保存</button>
        </form>
        <a class="text-link" href="{{ route('users.show') }}">マイページへ</a>
    </div>
@endsection
