<?php

namespace App\Http\Requests\Api\V1\Auth;

use App\Http\Requests\BaseFormRequest;
use App\Rules\TunisianPhone;
use Illuminate\Validation\Rule;

class CompleteRegistrationRequest extends BaseFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $memberId = auth()->guard('sanctum')->id();

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('members', 'email')->ignore($memberId)->whereNull('deleted_at')],
            'phone' => ['required', 'string', new TunisianPhone, Rule::unique('members', 'phone')->ignore($memberId)->whereNull('deleted_at')],
            'date_of_birth' => ['required', 'date', 'before:today'],
            'gender' => ['required', 'string', 'in:male,female'],
            'is_parent_account' => ['required', 'boolean'],
            'children' => ['sometimes', 'array'],
            'children.*.first_name' => ['required_with:children', 'string', 'max:255'],
            'children.*.last_name' => ['required_with:children', 'string', 'max:255'],
            'children.*.birth_date' => ['required_with:children', 'date', 'before_or_equal:'.now()->subYears(6)->toDateString()],
            'children.*.gender' => ['required_with:children', 'string', 'in:male,female'],
        ];
    }
}
