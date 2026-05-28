<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAddressRequest extends FormRequest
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
            'address_line_1'   => ['required', 'string', 'max:255'],
            'address_line_2'   => ['nullable', 'string', 'max:255'],
            'city'             => ['required', 'string', 'max:100'],
            'state'            => ['nullable', 'string', 'max:100'],
            'postcode'         => ['nullable', 'string', 'max:20'],
            'country'          => ['required', 'string', 'max:100'],
            'address_type_id'  => ['required', 'integer', 'exists:address_types,id'],
            'proof_of_address' => ['nullable', 'file', 'mimes:jpeg,png,jpg,pdf', 'max:5120'],
        ];
    }
}
