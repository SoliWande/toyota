<?php

namespace App\Http\Requests\Admin;

use App\Enums\AwardPeriod;
use App\Models\Award;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AwardDraftRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Award::class);
    }

    protected function prepareForValidation(): void
    {
        if ($this->hasAny(['month', 'year'])) {
            $year = $this->input('year');
            $month = $this->input('month');
            $this->merge(['period_date' => is_scalar($year) && is_scalar($month)
                ? $year.'-'.str_pad((string) $month, 2, '0', STR_PAD_LEFT).'-01'
                : null]);
        }
    }

    public function rules(): array
    {
        return [
            'period_type' => ['required', Rule::in([AwardPeriod::Monthly->value])],
            'period_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:1001-01-01', 'before:9999-12-01'],
        ];
    }
}
