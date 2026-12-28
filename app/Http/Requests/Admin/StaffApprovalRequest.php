<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\ReviewAccountRegistrationRequest;

final class StaffApprovalRequest extends ReviewAccountRegistrationRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('overrideStaffApproval', $this->route('account'));
    }

    public function rules(): array
    {
        return ['rejection_reason' => ['missing'], 'manager_id' => ['missing'], 'reviewer_id' => ['missing']]
            + parent::rules();
    }
}
