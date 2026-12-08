<?php

namespace App\Http\Requests;

/** Upload limits for fault photos (FR-15, NFR-03). */
trait PhotoRules
{
    /** @return array<string, list<string>> */
    protected function photoRules(): array
    {
        return [
            'photos' => ['nullable', 'array', 'max:'.config('mems.uploads.max_files')],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png', 'max:'.config('mems.uploads.max_kilobytes')],
        ];
    }

    /** @return array<string, string> */
    protected function photoMessages(): array
    {
        return [
            'photos.max' => 'Attach at most :max photos.',
            'photos.*.image' => 'Photos must be JPG or PNG images.',
            'photos.*.mimes' => 'Photos must be JPG or PNG images.',
            'photos.*.max' => 'Each photo must be 5 MB or smaller.',
            'photos.*.uploaded' => 'A photo could not be uploaded. Each photo must be 5 MB or smaller.',
        ];
    }
}
