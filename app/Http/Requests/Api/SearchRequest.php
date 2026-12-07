<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class SearchRequest extends FormRequest
{
    /** How far into the results `offset` + `limit` may reach. */
    public const int MAX_WINDOW = 10_000;

    public function authorize(): bool
    {
        return true;
    }

    public function after(): array
    {
        return [
            function ($validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                if ((int) $this->input('offset', 0) + (int) $this->input('limit', 20) > self::MAX_WINDOW) {
                    $validator->errors()->add('offset', 'offset + limit may not exceed '.self::MAX_WINDOW.'.');
                }
            },
        ];
    }

    public function rules(): array
    {
        return [
            'q' => [
                'required',
                'string',
                'min:1',
                'max:500',
                [
                    'description' => 'Free-text search query used to find matching content entries.',
                    'example' => 'homepage',
                ],
            ],
            'limit' => [
                'sometimes',
                'integer',
                'min:1',
                'max:100',
                [
                    'description' => 'Maximum number of search results to return.',
                    'example' => 20,
                ],
            ],
            'offset' => [
                'sometimes',
                'integer',
                'min:0',
                // Deep pages make the database sort and skip every row before them.
                'max:'.(self::MAX_WINDOW - 1),
                [
                    'description' => 'Number of matching results to skip before returning items.',
                    'example' => 0,
                ],
            ],
            'language' => [
                'sometimes',
                'string',
                'min:2',
                'max:5',
                [
                    'description' => 'Preferred language ISO code used for result resolution.',
                    'example' => 'en',
                ],
            ],
        ];
    }
}
