<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePromotionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'                        => ['required', 'string', 'max:255', 'unique:promotions,name'],
            'start_date'                  => ['required', 'date'],
            'end_date'                    => ['required', 'date', 'after_or_equal:start_date'],
            'status'                      => ['required', 'string', 'in:active,inactive'],
            'tiers'                       => ['nullable', 'array'],
            'tiers.*.referral_threshold'  => ['required_with:tiers', 'integer', 'min:1'],
            'tiers.*.reward_amount'       => ['required_with:tiers', 'numeric', 'min:0.01'],
            'tiers.*.is_incremental'      => ['nullable', 'boolean'],
            'tiers.*.increment_step'      => ['nullable', 'integer', 'min:1'],
        ];
    }
}
