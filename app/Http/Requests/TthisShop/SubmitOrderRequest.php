<?php

namespace App\Http\Requests\TthisShop;

use Illuminate\Foundation\Http\FormRequest;

class SubmitOrderRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'request_id' => ['required', 'string', 'min:16', 'max:64', 'regex:/\A[A-Za-z0-9_-]+\z/'],
            'customer_name' => ['required', 'string', 'min:2', 'max:120'],
            'customer_phone' => ['required', 'regex:/\A0[0-9]{8,9}\z/'],
            'items' => ['required', 'array', 'min:1', 'max:20'],
            'items.*.product_id' => ['required', 'integer', 'min:1'],
            'items.*.product_size_id' => ['required', 'integer', 'min:1'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
            'items.*.jersey_number' => ['nullable', 'string', 'regex:/\A[0-9]{1,2}\z/'],
            'slip' => ['required', 'file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:'.config('tthisshop.slip.max_kilobytes', 10240)],
        ];
    }
}
