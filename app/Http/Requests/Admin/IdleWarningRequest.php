<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class IdleWarningRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // akses sudah dibatasi middleware auth di routes/admin.php
    }

    /** @return array<string, array<string>> */
    public function rules(): array
    {
        return ['idle' => ['nullable', 'integer']];
    }
}
