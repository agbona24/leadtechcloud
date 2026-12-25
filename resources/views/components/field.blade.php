@props(['name', 'label', 'value' => '', 'type' => 'text', 'hint' => null])
<div>
  <label for="{{ $name }}">{{ $label }}</label>
  <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ $value }}" @error($name) aria-invalid="true" @enderror aria-describedby="{{ $name }}-note" {{ $attributes }}>
  <span id="{{ $name }}-note">@error($name)<em>{{ $message }}</em>@elseif ($hint)<small>{{ $hint }}</small>@enderror</span>
</div>
