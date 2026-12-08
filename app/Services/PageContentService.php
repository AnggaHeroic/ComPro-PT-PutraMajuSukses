<?php

namespace App\Services;

use App\Helpers\UploadHelper;
use App\Models\ActivityLog;
use App\Models\PageContent;
use App\Models\PageContentDefault;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Throwable;

class PageContentService
{
    /** @var array<string, array<string, string>> nilai yang belum disimpan, hanya selama pratinjau */
    private array $overrides = [];

    public function __construct(private ImageCleanupService $images, private ActivityLogService $logs) {}

    /** @return array<string, array<string, mixed>> */
    public function definitions(): array
    {
        return config('page_contents');
    }

    public function has(string $page): bool
    {
        return array_key_exists($page, $this->definitions());
    }

    /** @return array<string, array<string, mixed>> semua kolom satu halaman, kunci => definisi */
    public function fields(string $page): array
    {
        $fields = [];

        foreach ($this->definitions()[$page]['sections'] ?? [] as $section) {
            $fields += $section['fields'];
        }

        return $fields;
    }

    /** Isi tersimpan dan default kustom dimuat sekaligus (satu query) agar halaman publik tetap ringan. */
    public function resolve(string $page): PageContentSet
    {
        $query = fn (string $table, string $source) => DB::table($table)
            ->selectRaw("'{$source}' as src")
            ->addSelect('key', 'value', 'updated_at')
            ->where('page', $page);
        $rows = $query('page_contents', 'v')->unionAll($query('page_content_defaults', 'd'))->get();
        $defaults = $rows->where('src', 'd');
        $updatedAt = $defaults->max('updated_at');

        return new PageContentSet(
            $this->fields($page),
            array_keys($this->definitions()[$page]['sections'] ?? []),
            array_merge($rows->where('src', 'v')->pluck('value', 'key')->all(), $this->overrides[$page] ?? []),
            $defaults->pluck('value', 'key')->all(),
            $updatedAt ? Carbon::parse($updatedAt) : null,
            array_key_exists($page, $this->overrides),
        );
    }

    /**
     * Data terstruktur perusahaan untuk mesin pencari, diambil dari isi halaman Kontak Kami.
     *
     * @return array<string, mixed>
     */
    public function organizationSchema(PageContentSet $contact): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => $contact('company_logo_alt'),
            'url' => url('/'),
            'logo' => url($contact->image('company_logo')),
            'description' => $contact('footer_description'),
            'email' => $contact('contact_email'),
            'telephone' => $contact('contact_phone'),
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => $contact('contact_address'),
                'addressCountry' => 'ID',
            ],
        ];
    }

    /** Jalankan $render dengan isian yang belum disimpan. Tidak ada yang ditulis ke database. */
    public function previewing(string $page, array $submitted, callable $render): string
    {
        $this->overrides[$page] = $this->previewValues($page, $submitted);

        try {
            return $render();
        } finally {
            unset($this->overrides[$page]);
        }
    }

    /** @return array<string, string> baris tersimpan mentah */
    private function storedValues(string $page): array
    {
        return PageContent::where('page', $page)->pluck('value', 'key')->all();
    }

    /**
     * Hanya kolom yang terdaftar yang diproses; kunci lain diabaikan.
     *
     * @param  array<string, mixed>  $submitted
     * @param  array<string, UploadedFile>  $files  kunci kolom => gambar baru
     * @param  list<string>  $removals  kunci gambar yang dikembalikan ke bawaan
     */
    public function update(string $page, array $submitted, array $files, array $removals): void
    {
        $content = $this->resolve($page);
        $before = $this->storedValues($page);
        $newPaths = [];
        $oldPaths = [];

        try {
            DB::transaction(function () use ($page, $content, $submitted, $files, $removals, &$newPaths, &$oldPaths) {
                foreach ($this->fields($page) as $key => $field) {
                    $type = $field['type'] ?? 'text';

                    if ($type !== 'image') {
                        $this->saveText($content, $page, $key, $type, $submitted[$key] ?? null);

                        continue;
                    }

                    $old = $content->customImagePath($key);

                    if (isset($files[$key])) {
                        $newPaths[] = $path = UploadHelper::storeOrInvalid($files[$key], 'pages', "image_{$key}");
                        $this->save($page, $key, $path);
                        $oldPaths[] = $old;
                    } elseif (in_array($key, $removals, true) && $old !== null) {
                        $this->save($page, $key, null);
                        $oldPaths[] = $old;
                    }
                }
            });
        } catch (Throwable $e) {
            array_map($this->images->release(...), $newPaths);

            throw $e;
        }

        array_map($this->images->release(...), $oldPaths);
        $this->logChanges($page, $before);
    }

    /** Jadikan isi tersimpan sebagai default baru; tampilan website tidak berubah. */
    public function setDefault(string $page): void
    {
        $content = $this->resolve($page);
        $stored = $this->storedValues($page);
        $oldDefaults = $content->defaultValues();
        $new = $this->customDefaults($page, $stored + $oldDefaults);

        DB::transaction(function () use ($page, $new) {
            PageContentDefault::where('page', $page)->delete();

            foreach ($new as $key => $value) {
                PageContentDefault::create(['page' => $page, 'key' => $key, 'value' => $value]);
            }

            // Isi tersimpan kini identik dengan default, jadi barisnya tidak diperlukan lagi.
            PageContent::where('page', $page)->delete();
        });

        $this->releaseImages($page, $stored + $oldDefaults);

        $this->log(ActivityLog::ACTION_DEFAULT, $page);
    }

    /**
     * Kembali ke default bawaan tanpa mengubah tampilan website: isi yang hanya mengikuti
     * default kustom dipindahkan menjadi isi tersimpan.
     *
     * @return bool false bila halaman memang belum punya default kustom
     */
    public function clearDefault(string $page): bool
    {
        $content = $this->resolve($page);
        $defaults = $content->defaultValues();

        if ($defaults === []) {
            return false;
        }

        $stored = $this->storedValues($page);

        DB::transaction(function () use ($page, $defaults, $stored) {
            foreach (array_diff_key($defaults, $stored) as $key => $value) {
                PageContent::create(['page' => $page, 'key' => $key, 'value' => $value]);
            }

            PageContentDefault::where('page', $page)->delete();
        });

        $this->releaseImages($page, $defaults);

        $this->log(ActivityLog::ACTION_RESET, $page, ['cleared' => true]);

        return true;
    }

    public function reset(string $page): void
    {
        $content = $this->resolve($page);
        $custom = $content->hasCustomDefaults();
        $stored = $this->storedValues($page);

        PageContent::where('page', $page)->delete();

        $this->releaseImages($page, $stored);

        $this->log(ActivityLog::ACTION_RESET, $page, ['custom' => $custom]);
    }

    public function lastUpdatedAt(string $page): ?Carbon
    {
        $last = PageContent::where('page', $page)->max('updated_at');

        return $last ? Carbon::parse($last) : null;
    }

    private function saveText(PageContentSet $content, string $page, string $key, string $type, mixed $input): void
    {
        if (in_array($type, ['list', 'cards'], true)) {
            $items = array_values(array_map(
                fn ($item) => is_array($item)
                    ? ['title' => trim((string) ($item['title'] ?? '')), 'text' => trim((string) ($item['text'] ?? ''))]
                    : trim((string) $item),
                (array) ($input ?? []),
            ));

            $this->save($page, $key, $items === $content->defaultValue($key) ? null : json_encode($items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

            return;
        }

        // Baris baru dari browser (\r\n) disamakan agar bisa dibandingkan dengan teks bawaan.
        $value = trim(str_replace(["\r\n", "\r"], "\n", (string) $input));

        $this->save($page, $key, $value === $content->defaultValue($key) ? null : $value);
    }

    /** Null berarti sama dengan bawaan, jadi barisnya tidak perlu disimpan. */
    private function save(string $page, string $key, ?string $value): void
    {
        if ($value === null) {
            PageContent::where(['page' => $page, 'key' => $key])->delete();

            return;
        }

        PageContent::updateOrCreate(['page' => $page, 'key' => $key], ['value' => $value]);
    }

    /**
     * Nilai yang sama dengan teks bawaan sistem tidak perlu menjadi default kustom.
     *
     * @param  array<string, string>  $values
     * @return array<string, string>
     */
    private function customDefaults(string $page, array $values): array
    {
        $defaults = [];

        foreach ($this->fields($page) as $key => $field) {
            $raw = $values[$key] ?? null;
            $type = $field['type'] ?? 'text';

            $isBuiltIn = match (true) {
                $raw === null => true,
                $type === 'image' => false,
                in_array($type, ['list', 'cards'], true) => json_decode($raw, true) === ($field['default'] ?? null),
                default => $raw === (string) ($field['default'] ?? ''),
            };

            if (! $isBuiltIn) {
                $defaults[$key] = $raw;
            }
        }

        return $defaults;
    }

    /** @param array<string, string> $values kunci => nilai mentah */
    private function releaseImages(string $page, array $values): void
    {
        foreach ($this->fields($page) as $key => $field) {
            if (($field['type'] ?? 'text') === 'image' && isset($values[$key])) {
                $this->images->release($values[$key]);
            }
        }
    }

    /** @param array<string, string> $before */
    private function logChanges(string $page, array $before): void
    {
        $after = $this->storedValues($page);
        $sections = [];

        foreach ($this->definitions()[$page]['sections'] as $section) {
            foreach (array_keys($section['fields']) as $key) {
                if (($before[$key] ?? null) !== ($after[$key] ?? null)) {
                    $sections[$section['label']] = true;
                }
            }
        }

        if ($sections !== []) {
            $this->log(ActivityLog::ACTION_UPDATED, $page, ['sections' => array_keys($sections)]);
        }
    }

    private function previewValues(string $page, array $submitted): array
    {
        $values = [];

        foreach ($this->fields($page) as $key => $field) {
            $type = $field['type'] ?? 'text';

            if ($type === 'image' || ! array_key_exists($key, $submitted)) {
                continue;
            }

            $raw = $submitted[$key];

            if ($type === 'list' && is_array($raw)) {
                $items = array_values(array_filter(
                    array_map(fn ($item) => is_string($item) ? trim($item) : '', $raw),
                    fn (string $item) => $item !== '',
                ));
                $value = $items === [] ? null : json_encode($items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            } elseif ($type === 'cards' && is_array($raw)) {
                $cards = [];
                foreach ($raw as $card) {
                    $title = is_array($card) ? trim((string) ($card['title'] ?? '')) : '';
                    $text = is_array($card) ? trim((string) ($card['text'] ?? '')) : '';

                    if ($title !== '' || $text !== '') {
                        $cards[] = ['title' => $title, 'text' => $text];
                    }
                }
                $value = $cards === [] ? null : json_encode($cards, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            } elseif (is_string($raw)) {
                $value = trim(str_replace(["\r\n", "\r"], "\n", $raw));
                $value = mb_substr($value, 0, (int) ($field['max'] ?? 500));

                // Kolom wajib yang sedang dikosongkan: pakai nilai tersimpan agar pratinjau tidak rusak.
                if ($value === '' && ! ($field['optional'] ?? false)) {
                    $value = null;
                }
            } else {
                $value = null;
            }

            if ($value !== null) {
                $values[$key] = $value;
            }
        }

        return $values;
    }

    /** @param array<string, mixed>|null $changes */
    private function log(string $action, string $page, ?array $changes = null): void
    {
        $definition = $this->definitions()[$page];

        $this->logs->record($action, PageContent::class, $definition['id'], $definition['label'], $changes);
    }
}
