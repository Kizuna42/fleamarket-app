@extends('layouts.app')
@section('title', $item->name)
@section('content')
    <a class="back" href="{{ route('items.index') }}"><x-icon name="back"/>商品一覧</a>
    <div class="detail">
        <div class="product-image">
            <div class="photo">
                <img src="{{ $item->image }}" alt="{{ $item->name }}" width="760" height="760">
                @if($item->is_sold)<span class="sold">Sold · 売り切れ</span>@endif
            </div>
        </div>
        <div class="description">
            @if($item->brand_name)<span class="brand-name">{{ $item->brand_name }}</span>@endif
            <h1>{{ $item->name }}</h1>
            <p class="price">¥{{ number_format($item->price) }}<small>（税込）</small></p>
            <div class="social">
                <x-favorite :item="$item" :liked="(bool) ($item->my_likes_count ?? false)"/>
                <a href="#comments"><x-icon name="message"/>コメント {{ $commentsCount }}</a>
            </div>
            @if($item->is_sold)
                <p class="unavailable">売り切れました</p>
            @elseif(auth()->id() === $item->user_id)
                <p class="unavailable">出品中の商品です</p>
                <a class="text-link" href="{{ route('users.show') }}">出品一覧へ</a>
            @else
                <a class="primary full" href="{{ route('purchases.show', $item) }}"><x-icon name="cart"/>
                    {{ auth()->check() ? '購入手続きへ' : 'ログインして購入手続きへ' }}
                </a>
            @endif
            <section class="block">
                <h2>商品の説明</h2>
                <p class="user-text">{{ $item->description }}</p>
                <dl class="meta">
                    <div><dt>商品の状態</dt><dd>{{ $item->condition_name }}</dd></div>
                    <div><dt>カテゴリー</dt><dd class="categories">
                        @forelse($item->categories as $category)
                            <a href="{{ route('items.index', ['category' => $category->id]) }}">{{ $category->name }}</a>
                        @empty 未分類 @endforelse
                    </dd></div>
                </dl>
            </section>
            @if($item->user)
                <section class="block"><h2>出品者</h2><div class="person"><x-avatar :user="$item->user"/>{{ $item->user->name }}</div></section>
            @endif
            <section class="block" id="comments">
                <h2>コメント（{{ $commentsCount }}）</h2>
                @foreach($item->comments as $comment)
                    <article class="comment">
                        <div class="person">
                            @if($comment->user)<x-avatar :user="$comment->user"/>@endif
                            {{ $comment->user?->name ?? '退会したユーザー' }}
                            <time datetime="{{ $comment->created_at->toIso8601String() }}">{{ $comment->created_at->format('Y/m/d H:i') }}</time>
                        </div>
                        <p class="user-text">{{ $comment->content }}</p>
                    </article>
                @endforeach
                @auth
                    <form class="stack" action="{{ route('items.comments.store', $item) }}" method="post">
                        @csrf
                        <input type="hidden" name="screen" value="item">
                        <label for="content">商品へのコメント</label>
                        <textarea name="content" id="content" rows="3" required maxlength="255" aria-describedby="comment-note @error('content')comment-error @enderror" @error('content') aria-invalid="true" @enderror>{{ old('content') }}</textarea>
                        <small id="comment-note">255文字以内で入力してください。コメントは公開されます。</small>
                        @error('content')<p class="error" role="alert" id="comment-error">{{ $message }}</p>@enderror
                        <button class="secondary">コメントを送信</button>
                    </form>
                @else
                    <a class="text-link" href="{{ route('login') }}">ログインしてコメントする</a>
                @endauth
            </section>
        </div>
    </div>
@endsection
