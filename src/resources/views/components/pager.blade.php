@props(['page'])
@if($page->hasPages())
    <nav class="pager" aria-label="商品のページ">
        @if($page->previousPageUrl())<a href="{{ $page->previousPageUrl() }}"><x-icon name="back"/>前へ</a>@endif
        <span>{{ $page->currentPage() }} / {{ $page->lastPage() }}</span>
        @if($page->nextPageUrl())<a href="{{ $page->nextPageUrl() }}">次へ<x-icon name="next"/></a>@endif
    </nav>
@endif
