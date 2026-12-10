@php
    $rawVal = old($field, $jobCard->{$field});
    $isYes = $rawVal === true || $rawVal === 1 || $rawVal === '1';
    $isNo = $rawVal === false || $rawVal === 0 || $rawVal === '0';
@endphp
<div style="margin-bottom: 12px;">
    <label class="form-label" style="font-weight: 600; font-size: 0.85rem; display: block; margin-bottom: 6px;">{{ $label }}</label>
    <div style="display: flex; gap: 16px; align-items: center;">
        <label style="display: inline-flex; align-items: center; gap: 6px; font-size: 0.85rem; cursor: pointer;">
            <input type="radio" name="{{ $field }}" value="1" @checked($isYes)>
            <span>Yes</span>
        </label>
        <label style="display: inline-flex; align-items: center; gap: 6px; font-size: 0.85rem; cursor: pointer;">
            <input type="radio" name="{{ $field }}" value="0" @checked($isNo)>
            <span>No</span>
        </label>
    </div>
</div>
