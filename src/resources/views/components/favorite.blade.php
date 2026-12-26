@props(['item', 'compact' => false, 'filters' => [], 'liked' => null])
@php($liked ??= $item->isLikedBy(auth()->user()))
@auth
    <form class="favorite {{ $compact ? 'compact' : '' }}" action="{{ route('items.like.toggle', ['item' => $item] + $filters) }}" method="post" data-like>
        @csrf
        <input type="hidden" name="screen" value="{{ $compact ? 'catalogue' : 'item' }}">
        <button type="submit" aria-pressed="{{ $liked ? 'true' : 'false' }}"
            aria-label="{{ $item->name }}のいいね" @class(['liked' => $liked])>
            <x-icon name="heart"/>
            @unless($compact)いいね <span data-count>{{ $item->likes_count }}</span>@endunless
        </button>
    </form>
@else
    <a class="favorite {{ $compact ? 'compact' : '' }}" href="{{ route('login') }}" aria-label="ログインして{{ $item->name }}にいいね">
        <x-icon name="heart"/>
        @unless($compact)いいね {{ $item->likes_count }}@endunless
    </a>
@endauth
