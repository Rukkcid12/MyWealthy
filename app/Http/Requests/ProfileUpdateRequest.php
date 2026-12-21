<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array {
    return [
        'name'  => ['nullable','string','max:255'],
        'email' => ['sometimes','required','email','max:255',Rule::unique('users')->ignore($this->user())],
        'first_name' => ['nullable','string','max:100'],
        'last_name'  => ['nullable','string','max:100'],
        'phone'      => ['nullable','string','max:30'],
        'bio'        => ['nullable','string','max:1000'],
        'address_street'      => ['nullable','string','max:255'],
        'address_rt'          => ['nullable','string','max:10'],
        'address_rw'          => ['nullable','string','max:10'],
        'address_hamlet'      => ['nullable','string','max:100'],
        'address_village'     => ['nullable','string','max:100'],
        'address_postal_code' => ['nullable','string','max:10'],
        'address_district'    => ['nullable','string','max:100'],
        'address_regency'     => ['nullable','string','max:100'],
        'address_province'    => ['nullable','string','max:100'],
        'address_country'     => ['nullable','string','max:100'],
        'photo' => ['nullable','image','mimes:jpg,jpeg,png,webp','max:4096'],
    ];
    }
}
