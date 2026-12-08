@props(['label'])
@php($messages = collect($errors->get('photos'))->merge(collect($errors->get('photos.*'))->flatten())->unique())
<div class="field" data-photo-upload data-max-files="{{ config('mems.uploads.max_files') }}" data-max-bytes="{{ config('mems.uploads.max_kilobytes') * 1024 }}">
    <label class="form-label" for="photos">{{ $label }}</label>
    <div class="dropzone">
        <input type="file" id="photos" name="photos[]" accept="image/jpeg,image/png" multiple aria-describedby="photos-hint">
        <p><strong>Drop photos here or click to choose</strong><br>
            <span id="photos-hint">JPG or PNG, 5 MB each, up to {{ config('mems.uploads.max_files') }} photos</span></p>
    </div>
    <p class="invalid-feedback d-block" data-photo-error role="alert">{{ $messages->implode(' ') }}</p>
    <div class="photos" data-photo-previews></div>
</div>
