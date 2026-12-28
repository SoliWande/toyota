<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class CustomerLicensePlate implements ValidationRule
{
    public const MESSAGE = 'Biển số xe không đúng định dạng. Vui lòng nhập biển số thực tế, ví dụ: 51D-123.45.';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // Check separators in place, before SubmissionIntake::plate creates a comparison key.
        $plate = is_string($value) ? strtoupper(trim($value)) : '';
        if (strlen($plate) > 20 || ! preg_match(
            '/\A[1-9][0-9] *(?:- *)?(?:[A-Z]|LD|DA|KT|HC|CD|RM|MK|TD) *(?:- *)?(?:[0-9]{4}|[0-9]{3} *\.? *[0-9]{2})\z/',
            $plate
        )) {
            $fail(self::MESSAGE);
        }
    }
}
