@props(['items', 'mode' => 'catalogue', 'filters' => []])
<ul class="grid">
    @foreach($items as $item)
        <li>
            <a class="product" href="{{ route('items.show', $item) }}">
                <div class="photo">
                    <img src="{{ $item->image }}" alt="" @if($loop->index > 3) loading="lazy" @endif
                         decoding="async" width="520" height="520">
                    @if($item->is_sold && $mode !== 'buy')<span class="sold">Sold<span class="sr"> 売り切れ</span></span>@endif
                </div>
                <h2>{{ $item->name }}</h2>
                <div class="listing-line">
                    <strong>¥{{ number_format($item->purchase_price ?? $item->price) }}</strong>
                    @if($mode === 'catalogue')
                        <span @if(!$item->likes_count) hidden @endif><x-icon name="heart"/><span data-count>{{ $item->likes_count }}</span></span>
                    @endif
                </div>
                @if($mode === 'buy')
                    <p>{{ $item->purchase_status === \App\Models\Purchase::DEMO_ORDERED ? 'デモ注文' : 'テスト決済' }}</p>
                @else
                    <p>{{ $item->condition_name }}</p>
                @endif
            </a>
            @if($mode === 'catalogue')<x-favorite :item="$item" compact :filters="$filters"/>@endif
        </li>
    @endforeach
</ul>
<x-pager :page="$items"/>
