<?php

namespace App\Http\Requests\TthisShop;

use Illuminate\Foundation\Http\FormRequest;

class GetOrderRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return ['order_access_token' => ['required', 'string', 'min:16', 'max:512']];
    }
}
