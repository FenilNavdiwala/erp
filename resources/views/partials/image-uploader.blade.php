@php
    $isMultiple = $multiple ?? true;
    $uploaderKey = $key ?? preg_replace('/[^a-zA-Z0-9_-]/', '_', $field);
    $inputId = $id ?? $uploaderKey;
    $inputName = $isMultiple ? "{$field}[]" : $field;
    $existingList = is_array($existing ?? null) ? $existing : (filled($existing ?? null) ? [$existing] : []);
    $removeFieldName = $removeName ?? ($isMultiple ? "remove_photos[{$field}][]" : "remove_{$field}");
@endphp

<div class="erp-up-wrap">
    <div class="erp-up-actions">
        <label class="erp-up-btn" for="{{ $inputId }}">
            <i class="fa-solid fa-images"></i> Upload / Gallery
        </label>
        <button type="button" class="erp-up-btn erp-up-btn-cam" onclick="erpOpenPhotoCamera('{{ $uploaderKey }}', {{ $isMultiple ? 'true' : 'false' }})">
            <i class="fa-solid fa-camera"></i> Capture Photo
        </button>
        <input
            type="file"
            id="{{ $inputId }}"
            name="{{ $inputName }}"
            accept="image/*"
            {{ $isMultiple ? 'multiple' : '' }}
            data-uploader-key="{{ $uploaderKey }}"
            data-multiple="{{ $isMultiple ? '1' : '0' }}"
            onchange="erpHandlePhotoInput(this)"
            style="display: none;"
        >
        <input
            type="file"
            accept="image/*"
            capture="environment"
            data-camera-fallback="{{ $uploaderKey }}"
            onchange="erpHandleCameraFallback(this, '{{ $uploaderKey }}', {{ $isMultiple ? 'true' : 'false' }})"
            style="display: none;"
        >
    </div>

    <div class="erp-up-grid" data-uploader-grid="{{ $uploaderKey }}">
        @foreach($existingList as $photo)
            <div class="erp-up-thumb">
                <a href="{{ $photo }}" target="_blank"><img src="{{ $photo }}" alt="Uploaded photo"></a>
                <label class="erp-up-del" title="Delete photo">
                    <input
                        type="checkbox"
                        name="{{ $removeFieldName }}"
                        value="{{ $isMultiple ? $photo : '1' }}"
                        style="display: none;"
                        onchange="if (this.checked) { this.closest('.erp-up-thumb').style.display = 'none'; }"
                    >
                    &times;
                </label>
            </div>
        @endforeach
    </div>
</div>
