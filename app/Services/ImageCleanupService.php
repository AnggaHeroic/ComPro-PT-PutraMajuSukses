<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Menghapus gambar hanya bila tidak lagi dipakai. Berupa Service (bukan helper) karena harus
 * memeriksa database: satu file bisa dirujuk isi halaman sekaligus setelan default.
 */
class ImageCleanupService
{
    /**
     * Kolom yang menyimpan path gambar; dipakai untuk memeriksa referensi
     * sebelum file dihapus. Tambahkan di sini bila ada tabel baru.
     *
     * @var list<array{0: string, 1: string}>
     */
    private const REFERENCES = [
        ['service_categories', 'image_path'],
        ['service_categories', 'icon_image_path'],
        ['business_activities', 'image_path'],
        ['activity_images', 'image_path'],
        ['page_contents', 'value'],
        ['page_content_defaults', 'value'],
    ];

    /**
     * Hapus file lokal hanya bila tidak lagi direferensikan database.
     * URL eksternal (placeholder) dan nilai kosong diabaikan.
     * Panggil SETELAH baris database diperbarui/dihapus.
     */
    public function release(?string $path): bool
    {
        if (blank($path) || preg_match('#^https?://#i', $path) || str_contains($path, '..')) {
            return false;
        }

        foreach (self::REFERENCES as [$table, $column]) {
            if (DB::table($table)->where($column, $path)->exists()) {
                return false;
            }
        }

        $disk = Storage::disk(config('images.disk'));

        return $disk->exists($path) && $disk->delete($path);
    }
}
