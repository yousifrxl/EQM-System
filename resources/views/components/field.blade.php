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
        @elseif ($type === 'password')
            {{-- The eye button shows what was typed; the field turns back into a password before the form is sent. --}}
            <div class="reveal">
                <input type="password" {{ $shared->merge(['placeholder' => $placeholder]) }}>
                <button type="button" class="eye" data-reveal aria-controls="{{ $name }}" aria-pressed="false" aria-label="Show password" title="Show password">
                    <svg class="icon shown" viewBox="0 0 24 24" aria-hidden="true"><path d="M10 12a2 2 0 1 0 4 0a2 2 0 0 0-4 0"/><path d="M21 12c-2.4 4-5.4 6-9 6c-3.6 0-6.6-2-9-6c2.4-4 5.4-6 9-6c3.6 0 6.6 2 9 6"/></svg>
                    <svg class="icon hidden" viewBox="0 0 24 24" aria-hidden="true"><path d="M10.585 10.587a2 2 0 0 0 2.829 2.828"/><path d="M16.681 16.673a8.717 8.717 0 0 1-4.681 1.327c-3.6 0-6.6-2-9-6c1.272-2.12 2.712-3.678 4.32-4.674m2.86-1.146a9.055 9.055 0 0 1 1.82-.18c3.6 0 6.6 2 9 6c-.666 1.11-1.379 2.067-2.138 2.87"/><path d="M3 3l18 18"/></svg>
                </button>
            </div>
        @else
            <input type="{{ $type }}" value="{{ $value }}" {{ $shared->merge(['placeholder' => $placeholder]) }}>
        @endif
        @if ($hint)<small id="{{ $name }}-hint">{{ $hint }}</small>@endif
        @error($name)<p class="problem" id="{{ $name }}-problem">{{ $message }}</p>@enderror
    </div>
</div>
