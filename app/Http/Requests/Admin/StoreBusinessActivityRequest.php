<?php

namespace App\Http\Requests\Admin;

use App\Helpers\UploadHelper;
use App\Http\Requests\Admin\Concerns\IndonesianMessages;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreBusinessActivityRequest extends FormRequest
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
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'service_category_id' => ['required', 'integer', Rule::exists('service_categories', 'id')],
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable', 'string', 'max:150',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                // Alamat hanya perlu unik di dalam kategori yang sama.
                Rule::unique('business_activities', 'slug')
                    ->where('service_category_id', $this->input('service_category_id'))
                    ->ignore($this->route('activity')),
            ],
            'short_description' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:10000'],
            'image' => ['nullable', ...UploadHelper::rules()],
            'remove_image' => ['boolean'],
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
            'service_category_id' => 'Kategori',
            'name' => 'Nama aktivitas',
            'slug' => 'Alamat URL',
            'status' => 'Status',
            'short_description' => 'Deskripsi singkat',
            'description' => 'Deskripsi detail',
            'image' => 'Gambar',
        ];
    }
}
