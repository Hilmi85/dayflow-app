<?php

namespace App\Http\Requests\Finance;

use App\Enums\TransactionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $userId = $this->user()->id;

        return [
            'type' => ['required', Rule::enum(TransactionType::class)],
            'amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2', 'max:9999999999999.99'],
            'occurred_on' => ['required', 'date_format:Y-m-d'],
            'finance_category_id' => [
                'nullable',
                'integer',
                Rule::exists('finance_categories', 'id')
                    ->where('user_id', $userId)
                    ->where('type', $this->input('type')),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'finance_category_id.exists' => 'Choose one of your categories that matches the transaction type.',
        ];
    }
}
