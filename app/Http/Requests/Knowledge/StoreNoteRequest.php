<?php

namespace App\Http\Requests\Knowledge;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreNoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('is_pinned')) {
            $this->merge(['is_pinned' => $this->boolean('is_pinned')]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $userId = $this->user()->id;

        return [
            'title' => ['required', 'string', 'max:200'],
            'body' => ['nullable', 'string', 'max:50000'],
            'note_category_id' => [
                'nullable',
                'integer',
                Rule::exists('note_categories', 'id')->where('user_id', $userId),
            ],
            'bookmarked_url' => ['sometimes', 'nullable', 'string', 'max:2048', 'url:http,https'],
            'is_pinned' => ['sometimes', 'boolean'],
            'tags' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $tags = $this->input('tags');

                if (! is_string($tags) || $tags === '') {
                    return;
                }

                $tooLong = collect(explode(',', $tags))
                    ->map(fn (string $tag) => trim($tag))
                    ->filter()
                    ->contains(fn (string $tag) => mb_strlen($tag) > 60);

                if ($tooLong) {
                    $validator->errors()->add('tags', 'Each tag must be 60 characters or fewer.');
                }
            },
        ];
    }
}
