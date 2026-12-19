<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreGiftRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'gift_person_id'   => ['required', 'exists:gift_people,id'],
            'direction'        => ['required', 'in:received,given'],
            'gift_type'        => ['nullable', 'in:cash,item,service'], // ✅
            'gift_date'        => ['nullable', 'date'],
            'event'            => ['nullable', 'string', 'max:191'],
            'note'             => ['nullable', 'string'],
            'estimated_value'  => ['nullable', 'integer', 'min:0'],
            'reply_to_gift_id' => ['nullable', 'integer', 'exists:gifts,id'],
        ];
    }
}
