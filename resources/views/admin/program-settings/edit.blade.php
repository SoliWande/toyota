<x-admin.layout title="Cấu hình chương trình">
    @php
        $formValue = static fn (string $key, ?string $value) => is_string(old($key, $value)) ? old($key, $value) : '';
        $localDate = static fn ($date) => $date ? \App\Services\CompetitionTime::local($date)->format('Y-m-d\TH:i') : null;
    @endphp
    <section class="ad-program-settings" aria-labelledby="program-title">
        <h1 id="program-title">Cấu hình chương trình</h1>
        <form method="POST" action="{{ route('admin.program-settings.update') }}" class="ad-program-form">
            @csrf
            @method('PUT')
            <p>{{ \App\Services\CompetitionTime::LABEL }} · Để trống trường cần ẩn trên website.</p>
            <div class="ad-program-dates">
                @foreach (['starts_at' => 'Thời gian bắt đầu', 'ends_at' => 'Thời gian kết thúc'] as $field => $label)
                    <div class="ad-program-field">
                        <label for="{{ $field }}">{{ $label }}</label>
                        <input type="datetime-local" id="{{ $field }}" name="{{ $field }}" value="{{ $formValue($field, $localDate($settings->$field)) }}"
                            @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror>
                        @error($field)<p id="{{ $field }}-error" class="ad-program-field-error">{{ $message }}</p>@enderror
                    </div>
                @endforeach
            </div>
            <div class="ad-program-field">
                <label for="prize_details">Nội dung giải thưởng</label>
                <textarea id="prize_details" name="prize_details" rows="5" maxlength="2000" @error('prize_details') aria-invalid="true" aria-describedby="prize_details-error" @enderror>{{ $formValue('prize_details', $settings->prize_details) }}</textarea>
                @error('prize_details')<p id="prize_details-error" class="ad-program-field-error">{{ $message }}</p>@enderror
            </div>
            <div class="ad-program-field">
                <label for="hotline">Hotline hỗ trợ</label>
                <input type="tel" id="hotline" name="hotline" value="{{ $formValue('hotline', $settings->hotline) }}" maxlength="32"
                    @error('hotline') aria-invalid="true" aria-describedby="hotline-error" @enderror>
                @error('hotline')<p id="hotline-error" class="ad-program-field-error">{{ $message }}</p>@enderror
            </div>
            <div><x-admin.button type="submit">Lưu cấu hình</x-admin.button></div>
        </form>
        @if (session('program_settings_error') || $errors->any())
            <x-admin.toast id="program-settings-toast" :visible="true" :error="true">{{ session('program_settings_error') ?? 'Chưa lưu được cấu hình. Kiểm tra các trường báo lỗi.' }}</x-admin.toast>
        @elseif (session('program_settings_saved'))
            <x-admin.toast id="program-settings-toast" :visible="true">{{ session('program_settings_saved') }}</x-admin.toast>
        @endif
    </section>
</x-admin.layout>
