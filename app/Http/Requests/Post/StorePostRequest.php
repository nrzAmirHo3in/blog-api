<?php

namespace App\Http\Requests\Post;

use App\Enums\PostStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // احراز هویت با auth:sanctum انجام شده است
    }

    public function rules(): array
    {
        return [
            'title'   => ['required', 'string', 'max:255'],
            'content' => ['required', 'string'], // Markdown خام
            'excerpt' => ['nullable', 'string', 'max:500'],
            'image'   => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'], // حداکثر 4MB
            'status'  => ['sometimes', 'string', Rule::enum(PostStatus::class)],
        ];
    }
}
