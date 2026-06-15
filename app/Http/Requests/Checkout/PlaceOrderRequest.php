<?php

namespace App\Http\Requests\Checkout;

use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PlaceOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'address_id' => ['nullable', 'exists:addresses,id'],
            'label' => ['required_without:address_id', 'nullable', 'string', 'max:80'],
            'full_name' => ['required_without:address_id', 'nullable', 'string', 'max:120'],
            'phone' => ['required_without:address_id', 'nullable', 'string', 'max:30'],
            'line1' => ['required_without:address_id', 'nullable', 'string', 'max:255'],
            'line2' => ['nullable', 'string', 'max:255'],
            'city' => ['required_without:address_id', 'nullable', 'string', 'max:120'],
            'state' => ['required_without:address_id', 'nullable', 'string', 'max:120'],
            'postal_code' => ['required_without:address_id', 'nullable', 'string', 'max:30'],
            'country' => ['required_without:address_id', 'nullable', 'string', 'max:120'],
            'save_address' => ['sometimes', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
            'payment_method' => ['sometimes', Rule::in([PaymentMethod::CashOnDelivery->value])],
        ];
    }
}
