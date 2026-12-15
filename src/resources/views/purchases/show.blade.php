@extends('layouts.app')
@section('title', '購入手続き')
@section('content')
    @php
        $user = auth()->user();
        $addressReady = $user->hasShippingAddress();
        $useCard = $cardEnabled && old('payment_method', $paymentMethod) === 'credit_card';
    @endphp
    <a class="back" href="{{ route('items.show', $item) }}"><x-icon name="back"/>商品に戻る</a>
    <h1>購入手続き</h1>
    <p class="note">学習用のデモです。実際の支払いや発送はありません。</p>

    <form class="checkout" method="post" action="{{ route('purchases.store', $item) }}" data-order
        data-payment-url="{{ route('purchases.payment.update', $item) }}">
        @csrf
        <input type="hidden" name="screen" value="order">
        <script type="application/json" id="checkout-route">@json(route('purchases.create-session', $item))</script>
        <div>
            <div class="review-item">
                <img src="{{ $item->image }}" width="130" height="130" alt="">
                <div><h2>{{ $item->name }}</h2><p>{{ $item->condition_name }}</p><strong>¥{{ number_format($item->price) }}</strong></div>
            </div>
            <section class="block">
                <div class="row">
                    <h2>配送先</h2>
                    <a class="text-link" href="{{ route('purchases.address.edit', $item) }}">{{ $addressReady ? '変更する' : '配送先を登録' }}</a>
                </div>
                @if($addressReady)
                    <p>〒{{ $user->postal_code }}</p>
                    <p>{{ $user->address }} {{ $user->building_name }}</p>
                    <p>{{ $user->name }}</p>
                @else
                    <p>デモ用の郵便番号と住所を登録してください。</p>
                @endif
            </section>
            <fieldset class="methods">
                <legend>支払い方法</legend>
                @foreach(\App\Models\Purchase::PAYMENT_METHODS as $key => $label)
                    @php($card = $key === 'credit_card')
                    <label class="method">
                        <input type="radio" name="payment_method" value="{{ $key }}" data-label="{{ $label }}"
                            @checked($card === $useCard) @disabled($card && !$cardEnabled)>
                        <span>{{ $label }}
                            <small>{{ $card ? ($cardEnabled ? 'Stripeのテスト決済へ移動します' : 'テスト環境が未設定のため選べません') : '注文の記録のみ。支払い番号は発行されません' }}</small>
                        </span>
                    </label>
                @endforeach
                <noscript>カードのテストにはJavaScriptが必要です。</noscript>
            </fieldset>
        </div>
        <aside>
            <h2>注文内容</h2>
            <div class="row"><span>商品価格</span>¥{{ number_format($item->price) }}</div>
            <div class="row"><span>支払い方法</span><strong id="selected-payment">{{ \App\Models\Purchase::PAYMENT_METHODS[$useCard ? 'credit_card' : 'convenience_store'] }}</strong></div>
            <div class="row total"><span>合計（税込）</span><strong>¥{{ number_format($item->price) }}</strong></div>
            <p role="alert" class="error" id="order-error"></p>
            @if($addressReady)
                <button id="place-order" class="primary full" type="submit">{{ $useCard ? 'カードのテスト画面へ' : 'デモ注文を確定する' }}</button>
            @else
                <a class="primary full" href="{{ route('purchases.address.edit', $item) }}">配送先を入力する</a>
            @endif
            <p class="note">注文後はマイページで確認できます。</p>
        </aside>
    </form>
@endsection
