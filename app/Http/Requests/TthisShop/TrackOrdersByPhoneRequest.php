<?php

namespace App\Http\Requests\TthisShop;

use Illuminate\Foundation\Http\FormRequest;

class TrackOrdersByPhoneRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'customer_phone' => preg_replace('/\D+/', '', (string) $this->input('customer_phone')),
        ]);
    }

    public function rules(): array
    {
        return ['customer_phone' => ['required', 'regex:/\A0[0-9]{8,9}\z/']];
    }
}
