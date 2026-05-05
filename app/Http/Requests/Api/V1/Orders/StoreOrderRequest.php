<?php

namespace App\Http\Requests\Api\V1\Orders;

use App\Enums\System\MediaCollectionType;
use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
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
        $maxSize = config('media-library.max_file_size', 1024 * 1024 * 10);
        $mimes = implode(',', MediaCollectionType::PersonReference->mimeTypes());

        return [
            'product_name' => ['nullable', 'string', 'max:255'],
            'person_images' => ['required', 'array', 'min:1'],
            'person_images.*' => ['required', 'image', 'mimes:png,jpeg,jpg,webp', 'max:' . (int) ($maxSize / 1024)],
            'product_images' => ['required', 'array', 'min:1'],
            'product_images.*' => ['required', 'image', 'mimes:png,jpeg,jpg,webp', 'max:' . (int) ($maxSize / 1024)],
        ];
    }
}
