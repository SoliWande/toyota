@php($image = app(\App\Services\DealerSharingMetadata::class)->imageFor($editing))
<div class="dc-photo-field">
    <label class="text-sm font-medium" for="{{ $photoId }}">Ảnh đại lý (công khai)</label>
    <img src="{{ $image['url'] }}" alt="Xem trước ảnh đại lý" width="160" height="90" class="my-2 aspect-video w-40 rounded-lg object-cover" data-dealer-photo-preview>
    <input id="{{ $photoId }}" name="photo" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
        class="block w-full text-sm" data-dealer-photo-input aria-describedby="{{ $photoId }}-help {{ $photoId }}-error" @if ($errors->has('photo')) aria-invalid="true" @endif>
    <p id="{{ $photoId }}-help" class="mt-2 text-xs text-slate-500">JPG, PNG hoặc WebP, tối đa 5 MB và 4096 × 4096 px. Chọn ảnh mới để thay ảnh hiện tại.</p>
    <small id="{{ $photoId }}-error" class="text-red-700" role="alert" data-dc-field-error="photo" @unless($errors->has('photo')) hidden @endunless>{{ $errors->first('photo') }}</small>
</div>
