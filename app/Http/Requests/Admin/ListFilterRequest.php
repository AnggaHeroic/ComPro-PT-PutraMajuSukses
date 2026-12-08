<?php

namespace App\Http\Requests\Admin;

use App\Models\ActivityLog;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Query string halaman daftar admin. Nilai yang tidak sah dibuang (bukan ditolak), agar tautan
 * lama atau URL yang diketik salah tetap membuka daftarnya.
 */
class ListFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // akses sudah dibatasi middleware auth di routes/admin.php
    }

    protected function prepareForValidation(): void
    {
        $allowed = [
            'status' => ['published', 'draft'],
            'menu' => ActivityLog::menus(),
            'action' => array_keys(ActivityLog::actions()),
            'jenis' => array_keys(ActivityLog::groups()),
        ];

        $clean = [
            'q' => is_string($this->query('q')) ? trim($this->query('q')) : null,
            'category' => $this->integer('category') ?: null,
            'reorder' => $this->boolean('reorder'),
            'dari' => $this->validDate($this->query('dari')),
            'sampai' => $this->validDate($this->query('sampai')),
        ];

        foreach ($allowed as $key => $values) {
            $clean[$key] = in_array($this->query($key), $values, true) ? $this->query($key) : null;
        }

        $this->merge($clean);
    }

    /** @return array<string, array<string>> */
    public function rules(): array
    {
        return array_fill_keys(['q', 'status', 'category', 'reorder', 'menu', 'action', 'jenis', 'dari', 'sampai'], ['nullable']);
    }

    private function validDate(mixed $value): ?string
    {
        if (! is_string($value) || ! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m)) {
            return null;
        }

        // Tanggal mustahil (mis. 31 Februari) ditolak.
        return checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $value : null;
    }
}
