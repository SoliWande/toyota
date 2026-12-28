<?php

namespace App\Http\Requests\Auth;

use App\Enums\UserStatus;
use App\Models\User;
use App\Services\RegistrationPhone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('phone'))) {
            $phone = preg_replace('/\s+/u', '', $this->input('phone')) ?? $this->input('phone');
            $normalized = RegistrationPhone::normalize($phone);
            $this->merge(['phone' => $normalized === '' ? $phone : $normalized]);
        }
        if (is_string($this->input('email'))) {
            $this->merge(['email' => mb_strtolower(trim($this->input('email')))]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['bail', 'required', 'string', 'regex:/^0[1-9][0-9]{8,9}$/D'],
            'email' => ['bail', 'required', 'string', 'not_regex:/[\x00-\x1F\x7F]/', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255', 'confirmed', Password::min(8)],
            'dealer_id' => ['required', 'integer', Rule::exists('dealers', 'id')->where('is_active', true)],
            'role' => ['sometimes', 'required', Rule::in(['sales', 'dealer'])],
            'status' => ['prohibited'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            // Only disclose the pending notice on an otherwise valid, throttled registration.
            if ($validator->errors()->isEmpty() && ($message = $this->duplicateEmailMessage())) {
                $validator->errors()->add('email', $message);
            }
        }];
    }

    public function duplicateEmailMessage(): ?string
    {
        $status = User::where('email', $this->input('email'))->value('status');

        return match ($status) {
            null => null,
            UserStatus::Pending => 'Tài khoản này đã được đăng ký và đang chờ phê duyệt. Vui lòng chờ thông báo qua email.',
            default => 'Email này đã được đăng ký.',
        };
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Vui lòng nhập họ tên.',
            'name.string' => 'Họ tên không hợp lệ.',
            'name.max' => 'Họ tên không được vượt quá 255 ký tự.',
            'email.required' => 'Vui lòng nhập email.',
            'email.string' => 'Email không hợp lệ.',
            'email.email' => 'Email không hợp lệ.',
            'email.max' => 'Email không được vượt quá 255 ký tự.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
            'password.string' => 'Mật khẩu không hợp lệ.',
            'password.min' => 'Mật khẩu cần ít nhất 8 ký tự.',
            'password.max' => 'Mật khẩu không được vượt quá 255 ký tự.',
            'password.confirmed' => 'Mật khẩu xác nhận không khớp.',
            'dealer_id.required' => 'Vui lòng chọn đại lý.',
            'dealer_id.integer' => 'Đại lý không hợp lệ.',
            'dealer_id.exists' => 'Đại lý không tồn tại hoặc đang ngừng nhận đăng ký.',
            'role.in' => 'Vai trò đăng ký không hợp lệ.',
            'phone.required' => 'Vui lòng nhập số điện thoại.',
            'phone.regex' => 'Số điện thoại không hợp lệ.',
            'phone.string' => 'Số điện thoại không hợp lệ.',
            'status.prohibited' => 'Không được tự chọn trạng thái tài khoản.',
        ];
    }
}
