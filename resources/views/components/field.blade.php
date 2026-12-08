{{--
    One labelled form field with its validation message.
    type: text, email, password, number, date, datetime-local, textarea, select
    options: array of value => label, for selects
--}}
@props(['label', 'name', 'type' => 'text', 'value' => null, 'options' => [], 'placeholder' => null, 'hint' => null, 'required' => false])
@php
    $value = $type === 'password' ? null : old($name, $value instanceof BackedEnum ? $value->value : $value);
    $described = trim(($hint ? "$name-hint " : '').($errors->has($name) ? "$name-error" : ''));
    $shared = $attributes->except('class')->merge([
        'id' => $name,
        'name' => $name,
        'required' => $required,
        'aria-describedby' => $described ?: null,
        'aria-invalid' => $errors->has($name) ? 'true' : null,
    ]);
@endphp
<div {{ $attributes->only('class')->class('field') }}>
    <label class="form-label" for="{{ $name }}">{{ $label }}@if ($required)<span class="req" aria-hidden="true"> *</span>@endif</label>
    @if ($type === 'select')
        <select {{ $shared->class(['form-select', 'is-invalid' => $errors->has($name)]) }}>
            @if ($placeholder !== null)<option value="">{{ $placeholder }}</option>@endif
            @foreach ($options as $key => $text)
                <option value="{{ $key }}" @selected((string) $value === (string) $key)>{{ $text }}</option>
            @endforeach
        </select>
    @elseif ($type === 'textarea')
        <textarea {{ $shared->merge(['rows' => 4, 'placeholder' => $placeholder])->class(['form-control', 'is-invalid' => $errors->has($name)]) }}>{{ $value }}</textarea>
    @else
        <input type="{{ $type }}" value="{{ $value }}" {{ $shared->merge(['placeholder' => $placeholder])->class(['form-control', 'is-invalid' => $errors->has($name)]) }}>
    @endif
    @if ($hint)<div class="form-text" id="{{ $name }}-hint">{{ $hint }}</div>@endif
    @error($name)<div class="invalid-feedback d-block" id="{{ $name }}-error">{{ $message }}</div>@enderror
</div>
