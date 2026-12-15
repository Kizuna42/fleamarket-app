<!doctype html>
<html lang="ja">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="same-origin">
    <title>@yield('title', '商品を探す') | Coachtechフリマ</title>
    <link rel="icon" href="{{ asset('images/market.svg') }}">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <script defer src="{{ asset('js/store.js') }}"></script>
</head>
<body>
    <a class="skip" href="#main">本文へ移動</a>
    <header class="masthead">
        <div class="wrap mast-inner">
            <a class="brand" href="{{ route('items.index') }}" aria-label="Coachtechフリマ ホーム">
                <img src="{{ asset('images/market.svg') }}" width="35" height="35" alt="">
                <span>Flea<span class="brand-tail">market</span></span>
            </a>
            <form class="search" action="{{ route('items.index') }}" method="get" role="search">
                @foreach(($filters ?? []) as $key => $value)
                    @if($key !== 'search')<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif
                @endforeach
                <input type="search" name="search" value="{{ $search ?? '' }}" aria-label="商品名で検索"
                    placeholder="何をお探しですか？" maxlength="255">
                <button type="submit" aria-label="検索"><x-icon name="search"/></button>
            </form>
            <nav class="account" aria-label="アカウント">
                @auth
                    <a href="{{ route('users.show') }}" @if(request()->routeIs('users.*')) aria-current="page" @endif>
                        <x-icon name="user"/>マイページ
                    </a>
                    <form method="post" action="{{ route('logout') }}">@csrf<button>ログアウト</button></form>
                @else
                    <a href="{{ route('login') }}">ログイン</a>
                    <a href="{{ route('register') }}">会員登録</a>
                @endauth
                <a class="sell" href="{{ route('items.create') }}"><x-icon name="plus"/>出品<span>する</span></a>
            </nav>
        </div>
    </header>
    <main class="wrap" id="main">
        @if(session('success'))
            <div class="flash success" role="status"><x-icon name="check"/>{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="flash error" role="alert">{{ session('error') }}</div>
        @endif
        @if($errors->any())
            <div class="flash error" role="alert"><div>
                <strong>入力内容を確認してください</strong>
                <ul>@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul>
            </div></div>
        @endif
        @yield('content')
    </main>
    <div class="toast" role="status" id="notice" hidden></div>
    <footer><div class="wrap"><span>Coachtech フリマ</span><span>学習用デモ · 実際の取引はありません</span></div></footer>
</body>
</html>
