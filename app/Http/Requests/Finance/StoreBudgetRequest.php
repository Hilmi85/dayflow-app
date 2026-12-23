<?php

namespace App\Http\Requests\Finance;

use App\Enums\TransactionType;
use App\Models\Budget;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreBudgetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $period = $this->input('period_start');

        // Accept a month input (YYYY-MM) or any date in a month and normalise it
        // to the first day of that month.
        if (is_string($period) && preg_match('/^\d{4}-\d{2}$/', $period)) {
            $this->merge(['period_start' => $period.'-01']);
        } elseif (is_string($period) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $period)) {
            $this->merge(['period_start' => substr($period, 0, 7).'-01']);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $userId = $this->user()->id;
        $categoryId = $this->input('finance_category_id');

        return [
            'finance_category_id' => [
                'nullable',
                'integer',
                Rule::exists('finance_categories', 'id')
                    ->where('user_id', $userId)
                    ->where('type', TransactionType::Expense->value),
            ],
            'period_start' => ['required', 'date_format:Y-m-d'],
            'amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2', 'max:9999999999999.99'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $userId = $this->user()->id;
                $period = $this->input('period_start');
                $categoryId = $this->input('finance_category_id');
                $budget = $this->route('budget');

                // One budget per owner, category (nullable = overall), and month.
                // Checked in application code because MySQL unique indexes treat
                // multiple NULL categories as distinct rows.
                $duplicate = Budget::query()
                    ->where('user_id', $userId)
                    ->whereDate('period_start', $period)
                    ->when(
                        $categoryId === null || $categoryId === '',
                        fn ($query) => $query->whereNull('finance_category_id'),
                        fn ($query) => $query->where('finance_category_id', $categoryId),
                    )
                    ->when($budget instanceof Budget, fn ($query) => $query->whereKeyNot($budget->id))
                    ->exists();

                if ($duplicate) {
                    $validator->errors()->add('period_start', 'A budget for this category and month already exists.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'finance_category_id.exists' => 'Choose one of your expense categories.',
        ];
    }
}
