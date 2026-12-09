<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Customer;
use Illuminate\Foundation\Http\FormRequest;

class StoreCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Customer::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^(\+63|0)?[\d\s\-]{7,15}$/'],
            'address' => ['nullable', 'string', 'max:255'],
            'farm_notes' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];

        // Only admins may set the utang limit; for cashiers the field is never validated, so it never reaches validated().
        if ($this->user()?->can('updateCreditLimit', Customer::class)) {
            $rules['credit_limit'] = ['nullable', 'numeric', 'min:0', 'max:99999999.99'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Enter the customer name.',
            'phone.regex' => 'Enter a phone number like 0917 123 4567.',
            'credit_limit.numeric' => 'Enter the utang limit as an amount, like 10000.',
            'credit_limit.min' => 'The utang limit cannot be negative.',
            'credit_limit.max' => 'That utang limit is too large.',
        ];
    }
}
