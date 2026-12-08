<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // auth:sanctum middleware already ensures a user
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'distinct', 'exists:products,id'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:100'],
            'payment_token' => ['required', 'string'],
            // ശ്രദ്ധിക്കുക: price ഇവിടെ ഇല്ല. Client price അയച്ചാലും നമ്മൾ ignore ചെയ്യും.
        ];
    }
}
