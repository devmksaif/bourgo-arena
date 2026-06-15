<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\BaseFormRequest;
use App\Rules\TunisianPhone;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends BaseFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('members', 'email')->whereNull('deleted_at')->whereNull('parent_id')],
            'phone' => ['required', 'string', new TunisianPhone, Rule::unique('members', 'phone')->whereNull('deleted_at')->whereNull('parent_id')],
            'password' => ['required', 'confirmed', Password::defaults()],
            'date_of_birth' => ['required', 'date', 'before:today'],
            'gender' => ['required', 'string', 'in:male,female'],
            'is_family_account' => ['sometimes', 'boolean'],
        ];
    }
}
