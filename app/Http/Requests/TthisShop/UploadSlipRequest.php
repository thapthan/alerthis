<?php

namespace App\Http\Requests\TthisShop;

use Illuminate\Foundation\Http\FormRequest;

class UploadSlipRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'request_id' => ['required', 'string', 'min:16', 'max:64', 'regex:/\A[A-Za-z0-9_-]+\z/'],
            'order_access_token' => ['required', 'string', 'min:16', 'max:512'],
            'slip' => ['required', 'file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:5120'],
        ];
    }
}
