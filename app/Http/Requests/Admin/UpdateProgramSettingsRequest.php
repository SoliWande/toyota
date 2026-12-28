<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Services\RegistrationPhone;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProgramSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === UserRole::Admin && $this->user()->status === UserStatus::Active;
    }

    protected function prepareForValidation(): void
    {
        $hotline = $this->input('hotline');
        if (is_string($hotline)) {
            $this->merge(['hotline' => RegistrationPhone::normalize($hotline)]);
        }
    }

    public function rules(): array
    {
        $date = ['nullable', 'date_format:Y-m-d\TH:i', 'after_or_equal:1001-01-01', 'before:9999-01-01'];

        return [
            'starts_at' => $date,
            'ends_at' => [...$date, ...($this->filled('starts_at') ? ['after:starts_at'] : [])],
            'prize_details' => ['nullable', 'string', 'max:2000'],
            'hotline' => ['nullable', 'string', 'regex:/\A(?:0[35789][0-9]{8}|02[0-9]{9}|1[89]00[0-9]{4,6})\z/'],
        ];
    }

    public function messages(): array
    {
        return [
            'starts_at.*' => 'Chọn thời gian bắt đầu hợp lệ.',
            'ends_at.after' => 'Thời gian kết thúc phải sau thời gian bắt đầu.',
            'ends_at.*' => 'Chọn thời gian kết thúc hợp lệ.',
            'prize_details.*' => 'Nội dung giải thưởng phải là văn bản tối đa 2.000 ký tự.',
            'hotline.*' => 'Nhập số di động, số cố định hoặc tổng đài 1800/1900 hợp lệ.',
        ];
    }
}
