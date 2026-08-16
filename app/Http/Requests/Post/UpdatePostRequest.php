<?php

namespace App\Http\Requests\Post;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // بررسی مالکیت در Policy انجام می‌شود
    }

    public function rules(): array
    {
        return [
            'title'        => ['sometimes', 'required', 'string', 'max:255'],
            'content'      => ['sometimes', 'required', 'string'],
            'excerpt'      => ['nullable', 'string', 'max:500'],
            'image'        => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'],
            'remove_image' => ['sometimes', 'boolean'], // برای حذف تصویر فعلی
        ];
    }
}
