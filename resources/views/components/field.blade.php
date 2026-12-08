{{--
    One form line: the label, the control and its validation message.
    type: text, email, password, number, date, datetime-local, file, textarea, select, checkbox
    options: array of value => label, for selects
--}}
@props(['label', 'name', 'type' => 'text', 'value' => null, 'options' => [], 'placeholder' => null, 'hint' => null, 'required' => false])
@php
    $value = $type === 'password' ? null : old($name, $value instanceof BackedEnum ? $value->value : $value);
    $described = trim(($hint ? "$name-hint " : '').($errors->has($name) ? "$name-problem" : ''));
    $shared = $attributes->merge([
        'id' => $name,
        'name' => $name,
        'required' => $required,
        'aria-describedby' => $described ?: null,
        'aria-invalid' => $errors->has($name) ? 'true' : null,
    ]);
@endphp
<div @class(['line', 'tick' => $type === 'checkbox'])>
    <label for="{{ $name }}">{{ $label }}@if ($required)<span class="star" aria-hidden="true"> *</span>@endif</label>
    <div>
        @if ($type === 'select')
            <select {{ $shared }}>
                @if ($placeholder !== null)<option value="">{{ $placeholder }}</option>@endif
                @foreach ($options as $key => $text)
                    <option value="{{ $key }}" @selected((string) $value === (string) $key)>{{ $text }}</option>
                @endforeach
            </select>
        @elseif ($type === 'textarea')
            <textarea {{ $shared->merge(['rows' => 3]) }}>{{ $value }}</textarea>
        @elseif ($type === 'checkbox')
            <input type="checkbox" value="1" @checked($value) {{ $shared }}>
        @else
            <input type="{{ $type }}" value="{{ $value }}" {{ $shared->merge(['placeholder' => $placeholder]) }}>
        @endif
        @if ($hint)<small id="{{ $name }}-hint">{{ $hint }}</small>@endif
        @error($name)<p class="problem" id="{{ $name }}-problem">{{ $message }}</p>@enderror
    </div>
</div>
