<?php

namespace App\Http\Requests\Finance;

use App\Models\FinanceCategory;
use Illuminate\Validation\Validator;

class UpdateFinanceCategoryRequest extends StoreFinanceCategoryRequest
{
    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $category = $this->route('category');

                if (! $category instanceof FinanceCategory || $validator->errors()->isNotEmpty()) {
                    return;
                }

                $newType = $this->input('type');

                if ($newType !== $category->type->value && $category->transactions()->exists()) {
                    $validator->errors()->add('type', 'Type cannot be changed while the category still has transactions.');
                }
            },
        ];
    }
}
