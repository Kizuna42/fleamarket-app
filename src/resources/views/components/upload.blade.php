@props(['name', 'label', 'optional' => false])
<div class="field upload">
    <label for="{{ $name }}">{{ $label }}@if($optional)<small>任意</small>@endif</label>
    <div class="picker">
        <img alt="選択した画像のプレビュー" hidden>
        <input name="{{ $name }}" id="{{ $name }}" type="file" accept="image/jpeg,image/png,image/gif"
            @required(!$optional) aria-describedby="{{ $name }}-info">
    </div>
    <small id="{{ $name }}-info">JPEG・PNG・GIF、2MBまで。写真の個人情報にご注意ください。</small>
    @error($name)<span class="error">{{ $message }}</span>@enderror
</div>
