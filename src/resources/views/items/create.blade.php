@extends('layouts.app')
@section('title', '商品の出品')
@section('content')
    <div class="form-page">
        <h1>商品の出品</h1>
        <form class="stack" method="post" action="{{ route('items.store') }}" enctype="multipart/form-data">
            @csrf
            <x-upload name="image" label="商品画像"/>
            <x-field name="name" label="商品名" maxlength="255"/>
            <x-field name="brand_name" label="ブランド名" optional maxlength="255"/>
            <fieldset>
                <legend>カテゴリー<small>1つ以上選択</small></legend>
                <div class="tags">
                    @foreach($categories as $category)
                        <label><input type="checkbox" name="categories[]" value="{{ $category->id }}"
                            @checked(in_array($category->id, (array) old('categories', [])))>
                            <span>{{ $category->name }}</span>
                        </label>
                    @endforeach
                </div>
                @error('categories')<p class="error">{{ $message }}</p>@enderror
            </fieldset>
            <div class="field">
                <label for="condition">商品の状態</label>
                <select name="condition" id="condition" required>
                    <option disabled value="" @selected(!old('condition'))>選択してください</option>
                    @foreach(\App\Models\Item::CONDITION_NAMES as $value => $label)
                        <option value="{{ $value }}" @selected(old('condition') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="description">商品の説明</label>
                <textarea name="description" id="description" required rows="5" maxlength="5000" placeholder="サイズや使用期間、傷や汚れの状態を記載しましょう。">{{ old('description') }}</textarea>
                @error('description')<span class="error">{{ $message }}</span>@enderror
            </div>
            <x-field type="number" name="price" min="1" max="99999999" step="1" inputmode="numeric" label="販売価格（円）" hint="1〜99,999,999円"/>
            <button class="primary">出品する</button>
        </form>
    </div>
@endsection
