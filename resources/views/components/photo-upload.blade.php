@props(['label'])
@php($messages = collect($errors->get('photos'))->merge(collect($errors->get('photos.*'))->flatten())->unique())
<div class="line" data-photo-upload data-max-files="{{ config('mems.uploads.max_files') }}" data-max-bytes="{{ config('mems.uploads.max_kilobytes') * 1024 }}">
    <label for="photos">{{ $label }}</label>
    <div>
        <input type="file" id="photos" name="photos[]" accept="image/jpeg,image/png" multiple aria-describedby="photos-hint">
        <small id="photos-hint">Up to {{ config('mems.uploads.max_files') }} photos, JPG or PNG, 5 MB each</small>
        <p class="problem" data-photo-error role="alert">{{ $messages->implode(' ') }}</p>
        <div class="photos" data-photo-previews></div>
    </div>
</div>
