<?php

namespace App\Http\Requests\Admin;

use App\Helpers\CategoryIconHelper;
use App\Helpers\UploadHelper;
use App\Http\Requests\Admin\Concerns\IndonesianMessages;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreServiceCategoryRequest extends FormRequest
{
    use IndonesianMessages;

    protected function prepareForValidation(): void
    {
        $slug = trim((string) $this->input('slug'));

        $this->merge([
            // Kosong = dibuat otomatis dari nama saat diterbitkan.
            'slug' => $slug !== '' ? Str::lower($slug) : null,
            'is_published' => $this->has('status')
                ? $this->input('status') === 'published'
                : $this->boolean('is_published'),
            'remove_image' => $this->boolean('remove_image'),
            'remove_icon_image' => $this->boolean('remove_icon_image'),
            'icon' => $this->filled('icon') ? $this->input('icon') : null,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'slug' => [
                'nullable', 'string', 'max:120',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('service_categories', 'slug')->ignore($this->route('category')),
            ],
            'description' => ['nullable', 'string', 'max:2000'],
            'image' => ['nullable', ...UploadHelper::rules()],
            'remove_image' => ['boolean'],
            // Ikon: pilih dari whitelist, atau unggah gambar kustom (diutamakan bila ada).
            'icon' => ['nullable', 'string', Rule::in(CategoryIconHelper::keys())],
            'icon_image' => ['nullable', ...UploadHelper::rules()],
            'remove_icon_image' => ['boolean'],
            'status' => ['nullable', Rule::in(['published', 'draft'])],
            'is_published' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'Nama kategori',
            'slug' => 'Alamat URL',
            'status' => 'Status',
            'description' => 'Deskripsi',
            'image' => 'Gambar',
            'icon' => 'Ikon',
            'icon_image' => 'Ikon kustom',
        ];
    }
}
