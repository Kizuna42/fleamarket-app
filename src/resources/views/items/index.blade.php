@extends('layouts.app')
@section('title', $tab === 'mylist' ? 'マイリスト' : '商品を探す')
@php
    $filters = array_filter(compact('tab', 'category', 'sort', 'available', 'search'), fn($value) => $value !== null && $value !== '' && $value !== false);
    $filtered = $search !== '' || $category !== null || $available || $sort !== 'newest';
@endphp
@section('content')
    <div class="shelf">
        <nav class="tabs" aria-label="商品一覧の切り替え">
            <a href="{{ route('items.index', ['tab' => 'recommend'] + $filters) }}" @if($tab === 'recommend') aria-current="page" @endif>おすすめ</a>
            <a href="{{ route('items.index', ['tab' => 'mylist'] + $filters) }}" @if($tab === 'mylist') aria-current="page" @endif>
                <x-icon name="heart"/> マイリスト
            </a>
        </nav>
        <form class="filters" action="{{ route('items.index') }}" method="get">
            <input type="hidden" name="tab" value="{{ $tab }}">
            @if($search !== '')<input type="hidden" name="search" value="{{ $search }}">@endif
            <label class="choice"><input type="checkbox" name="available" value="1" @checked($available)>販売中のみ</label>
            <select name="category" aria-label="カテゴリー">
                <option value="">すべてのカテゴリー</option>
                @foreach($categories as $option)
                    <option value="{{ $option->id }}" @selected((int) $category === $option->id)>{{ $option->name }}</option>
                @endforeach
            </select>
            <select name="sort" aria-label="並び順">
                <option value="newest" @selected($sort === 'newest')>新着順</option>
                <option value="low" @selected($sort === 'low')>価格の安い順</option>
                <option value="high" @selected($sort === 'high')>価格の高い順</option>
            </select>
            <button class="light"><x-icon name="filter"/>適用</button>
        </form>
    </div>
    <div class="section-head">
        <h1>{{ $search !== '' ? '「'.$search.'」の検索結果' : ($tab === 'mylist' ? 'マイリスト' : ($categories->firstWhere('id', $category)?->name ?? 'すべての商品')) }}</h1>
        <span>{{ number_format($items->total()) }}件</span>
        @if($filtered)<a href="{{ route('items.index', ['tab' => $tab]) }}">条件をクリア</a>@endif
    </div>
    @if($items->count())
        <x-grid :items="$items" :filters="$filters + ['page' => $items->currentPage()]"/>
    @elseif($tab === 'mylist' && !auth()->check())
        <section class="empty"><x-icon name="heart"/><h2>気になる商品を保存できます</h2>
            <a class="primary" href="{{ route('login') }}">ログインしてマイリストを見る</a>
        </section>
    @else
        <section class="empty"><x-icon name="search"/>
            <h2>{{ $tab === 'mylist' && !$filtered ? 'いいねした商品はまだありません' : '条件に合う商品がありません' }}</h2>
            <p>{{ $tab === 'mylist' ? 'ハートを押した商品がここに並びます。' : 'キーワードを短くするか、絞り込み条件を変更してください。' }}</p>
            <a class="primary" href="{{ route('items.index') }}">すべての商品を見る</a>
        </section>
    @endif
@endsection
