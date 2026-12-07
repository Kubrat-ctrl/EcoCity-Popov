@props(['name', 'label', 'type' => 'text', 'value' => null, 'required' => false, 'hint' => null, 'autocomplete' => null])
@php
    $id = 'f-'.$name;
    $err = $errors->first($name);
    $desc = trim(($hint ? $id.'-hint ' : '').($err ? $id.'-err' : ''));
@endphp
<div class="field{{ $err ? ' has-error' : '' }}">
    <label for="{{ $id }}">{{ $label }}@if($required) <span aria-hidden="true">*</span>@endif</label>
    <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}"
           value="{{ $type === 'password' ? '' : old($name, $value) }}"
           @required($required)
           @if($autocomplete) autocomplete="{{ $autocomplete }}" @endif
           @if($desc !== '') aria-describedby="{{ $desc }}" @endif
           @if($err) aria-invalid="true" @endif
           {{ $attributes }}>
    @if($hint)<p class="hint" id="{{ $id }}-hint">{{ $hint }}</p>@endif
    @if($err)<p class="error" id="{{ $id }}-err">{{ $err }}</p>@endif
</div>
