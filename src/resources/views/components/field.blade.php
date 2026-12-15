@props(['name', 'label', 'type' => 'text', 'value' => '', 'optional' => false, 'hint' => null])
<div class="field">
    <label for="{{ $name }}">{{ $label }}@if($optional)<small>任意</small>@endif</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}"
        @if($type !== 'password') value="{{ old($name, $value) }}" @endif
        @required(!$optional) {{ $attributes }} @if($hint)aria-describedby="{{ $name }}-hint"@endif
        @error($name) aria-invalid="true" aria-errormessage="{{ $name }}-error" @enderror>
    @if($hint)<small id="{{ $name }}-hint">{{ $hint }}</small>@endif
    @error($name)<span class="error" id="{{ $name }}-error">{{ $message }}</span>@enderror
</div>
