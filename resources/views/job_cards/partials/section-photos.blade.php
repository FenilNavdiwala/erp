@php
    $photos = is_array($jobCard->{$field}) ? $jobCard->{$field} : [];
@endphp
<div style="margin-bottom: 14px;">
    <label class="form-label" for="{{ $field }}" style="font-weight: 600; font-size: 0.85rem;">{{ $label ?? 'Photos' }}</label>
    @include('partials.image-uploader', [
        'field' => $field,
        'multiple' => true,
        'existing' => $photos,
    ])
    @error($field . '.*')
        <div style="color: #dc2626; font-size: 0.8rem; margin-top: 4px;">{{ $message }}</div>
    @enderror
</div>
