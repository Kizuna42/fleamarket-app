@extends('layouts.app')
@section('title', 'マイページ')
@section('content')
    <div class="profile">
        <x-avatar :user="$user"/>
        <h1>{{ $user->name }}</h1>
        <a class="light" href="{{ route('users.edit') }}">プロフィールを編集</a>
    </div>
    <nav class="tabs profile-tabs" aria-label="マイページ">
        <a href="{{ route('users.show', ['tab' => 'sell']) }}" @if($tab === 'sell') aria-current="page" @endif>出品した商品</a>
        <a href="{{ route('users.show', ['tab' => 'buy']) }}" @if($tab === 'buy') aria-current="page" @endif>購入した商品</a>
    </nav>
    @if($items->count())
        <x-grid :items="$items" :mode="$tab"/>
    @else
        <section class="empty">
            <h2>{{ $tab === 'buy' ? '購入した商品はまだありません' : '出品した商品はまだありません' }}</h2>
            <a class="primary" href="{{ route($tab === 'buy' ? 'items.index' : 'items.create') }}">{{ $tab === 'buy' ? '商品を探す' : '初めての出品' }}</a>
        </section>
    @endif
@endsection
