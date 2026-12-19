<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateGiftRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array { return (new StoreGiftRequest())->rules(); }
}
