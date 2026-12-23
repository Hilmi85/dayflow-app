<?php

namespace App\Http\Requests\Finance;

use App\Enums\TransactionType;
use App\Models\FinanceCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFinanceCategoryRequest extends FormRequest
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
        $category = $this->route('category');

        return [
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('finance_categories')
                    ->where(fn ($query) => $query->where('user_id', $userId)->where('type', $this->input('type')))
                    ->ignore($category instanceof FinanceCategory ? $category->id : null),
            ],
            'type' => ['required', Rule::enum(TransactionType::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.unique' => 'You already have a category with this name and type.',
        ];
    }
}
