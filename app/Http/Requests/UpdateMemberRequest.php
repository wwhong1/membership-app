<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMemberRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name'          => ['required', 'string', 'max:255'],
            'email'         => [
                'required',
                'email:rfc',
                'max:255',
                Rule::unique('members', 'email')->ignore($this->route('member')),
            ],
            'password'      => ['nullable', 'string', 'min:8', 'confirmed'],
            'referral_code' => [
                'nullable',
                'string',
                Rule::exists('members', 'referral_code')->where('status', 'approved'),
            ],
            'profile_image' => ['nullable', 'file', 'mimes:jpeg,png,jpg,gif', 'max:2048'],
        ];
    }
}
