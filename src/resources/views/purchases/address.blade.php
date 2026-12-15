@extends('layouts.app')
@section('title', '配送先の変更')
@section('content')
    <div class="form-page narrow">
        <h1>配送先の変更</h1>
        <p class="note">プロフィールの配送先も更新されます。実在する住所は使わないでください。</p>
        <form class="stack" method="post" action="{{ route('purchases.address.store', $item) }}">
            @csrf
            <input type="hidden" name="screen" value="address">
            <x-address :user="auth()->user()"/>
            <button class="primary">保存して購入手続きに戻る</button>
        </form>
        <a class="text-link" href="{{ route('purchases.show', $item) }}">変更せずに戻る</a>
    </div>
@endsection
