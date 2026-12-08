<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;

/**
 * Isi satu halaman publik yang siap dibaca view: $content('kunci'). Hanya membaca;
 * dibuat oleh PageContentService::resolve().
 */
class PageContentSet
{
    /**
     * @param  array<string, array<string, mixed>>  $fields  kunci => definisi kolom
     * @param  list<string>  $sections
     * @param  array<string, string>  $stored  isi yang diubah admin
     * @param  array<string, string>  $defaults  setelan default kustom
     */
    public function __construct(
        private readonly array $fields,
        private readonly array $sections,
        private readonly array $stored = [],
        private readonly array $defaults = [],
        private readonly ?Carbon $defaultsUpdatedAt = null,
        private readonly bool $previewing = false,
    ) {}

    /** Nilai yang dipakai: isi tersimpan, lalu setelan default kustom, lalu teks bawaan sistem. */
    public function get(string $key): string
    {
        // Kolom opsional boleh disimpan kosong (artinya disembunyikan); selebihnya kosong = default.
        if (array_key_exists($key, $this->stored)) {
            return (string) $this->stored[$key];
        }

        $defaults = $this->defaults;

        return array_key_exists($key, $defaults)
            ? (string) $defaults[$key]
            : (string) ($this->fields[$key]['default'] ?? '');
    }

    public function list(string $key): array
    {
        $items = $this->decoded($key);

        return is_array($items) && $items !== []
            ? array_values(array_filter($items, 'is_string'))
            : (array) ($this->fields[$key]['default'] ?? []);
    }

    public function cards(string $key): array
    {
        $items = $this->decoded($key);

        if (is_array($items) && $items !== []) {
            $cards = [];
            foreach ($items as $item) {
                if (is_array($item) && is_string($item['title'] ?? null) && is_string($item['text'] ?? null)) {
                    $cards[] = ['title' => $item['title'], 'text' => $item['text']];
                }
            }

            if ($cards !== []) {
                return $cards;
            }
        }

        return (array) ($this->fields[$key]['default'] ?? []);
    }

    /**
     * Teks judul dengan penanda warna: *kata* tampil dengan $class, baris baru menjadi <br>.
     * Teks di-escape lebih dulu, jadi HTML dari admin tidak pernah dieksekusi.
     */
    public function rich(string $key, string $class = 'text-primary'): HtmlString
    {
        $html = e(str_replace(["\r\n", "\r"], "\n", $this->get($key)));
        $html = preg_replace('/\*(.+?)\*/s', '<span class="'.e($class).'">$1</span>', $html);

        return new HtmlString(nl2br($html, false));
    }

    public function image(string $key): string
    {
        $custom = $this->customImagePath($key);

        if ($custom !== null) {
            return Storage::disk(config('images.disk'))->url($custom);
        }

        return $this->defaultImage($key);
    }

    public function defaultImage(string $key): string
    {
        $path = $this->defaults[$key] ?? null;

        if (filled($path)) {
            return Storage::disk(config('images.disk'))->url($path);
        }

        $default = (string) ($this->fields[$key]['default'] ?? '');

        return str_starts_with($default, '/') ? asset(ltrim($default, '/')) : $default;
    }

    /** Path gambar unggahan admin (relatif terhadap disk), atau null bila memakai bawaan. */
    public function customImagePath(string $key): ?string
    {
        return filled($this->stored[$key] ?? null) ? $this->stored[$key] : null;
    }

    /** Atribut penanda bagian; hanya terisi saat pratinjau bagian. */
    public function mark(string $section): HtmlString
    {
        if (! $this->previewing || ! in_array($section, $this->sections, true)) {
            return new HtmlString('');
        }

        return new HtmlString(' data-cms-section="'.e($section).'"');
    }

    /** @return array<string, string> */
    public function defaultValues(): array
    {
        return $this->defaults;
    }

    public function hasCustomDefaults(): bool
    {
        return $this->defaults !== [];
    }

    public function defaultsUpdatedAt(): ?Carbon
    {
        return $this->defaultsUpdatedAt;
    }

    /** Isi daftar (list/cards): tersimpan, lalu default kustom; null bila keduanya tidak ada. */
    private function decoded(string $key): mixed
    {
        $raw = $this->stored[$key] ?? $this->defaults[$key] ?? null;

        return $raw === null ? null : json_decode($raw, true);
    }

    /**
     * Nilai default yang berlaku untuk sebuah kolom: default kustom bila ada, selain itu bawaan sistem.
     * Teks => string; list/cards => array; gambar => path (default kustom) atau URL/path bawaan.
     */
    public function defaultValue(string $key): mixed
    {
        $field = $this->fields[$key] ?? [];
        $type = $field['type'] ?? 'text';
        $custom = $this->defaults[$key] ?? null;

        if ($type === 'list' || $type === 'cards') {
            $decoded = $custom === null ? null : json_decode($custom, true);

            return is_array($decoded) && $decoded !== [] ? $decoded : (array) ($field['default'] ?? []);
        }

        return $custom !== null ? (string) $custom : (string) ($field['default'] ?? '');
    }

    public function __invoke(string $key): string
    {
        return $this->get($key);
    }
}
