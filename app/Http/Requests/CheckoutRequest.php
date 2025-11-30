<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'hold_id' => ['required', 'string', 'uuid', 'exists:holds,id'],
            'user_ref' => ['required', 'string', 'max:255'],
            'payment_method' => ['required', 'string', 'in:stripe,paypal,mock'],
        ];
    }
}

