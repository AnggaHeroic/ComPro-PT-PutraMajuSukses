<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Admin\Concerns\IndonesianMessages;
use Illuminate\Foundation\Http\FormRequest;

/** Urutan aktivitas dikelompokkan per kategori: orders[id_kategori][] = id aktivitas. */
class ReorderActivitiesRequest extends FormRequest
{
    use IndonesianMessages;

    public function authorize(): bool
    {
        return true; // akses sudah dibatasi middleware auth di routes/admin.php
    }

    /** @return array<string, array<string>> */
    public function rules(): array
    {
        return [
            'orders' => ['required', 'array', 'min:1'],
            'orders.*' => ['required', 'array', 'min:1'],
            'orders.*.*' => ['integer', 'distinct'],
            // Filter kategori yang sedang dibuka, agar kembali ke daftar yang sama.
            'category' => ['nullable', 'integer'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['orders' => 'Urutan', 'orders.*' => 'Urutan', 'orders.*.*' => 'Urutan'];
    }
}
