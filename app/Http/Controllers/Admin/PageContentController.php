<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\RedirectHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PreviewPageContentRequest;
use App\Http\Requests\Admin\UpdatePageContentRequest;
use App\Services\PageContentService;
use App\Services\ServiceCategoryService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Throwable;

class PageContentController extends Controller
{
    public function __construct(
        private PageContentService $pageService,
        private ServiceCategoryService $categoryService,
    ) {}

    public function index(): View
    {
        return view('admin.pages.index', ['pages' => $this->pageService->definitions()]);
    }

    public function edit(Request $request, string $page): View
    {
        abort_unless($this->pageService->has($page), 404);

        return view('admin.pages.edit', [
            'page' => $page,
            'definition' => $this->pageService->definitions()[$page],
            'content' => $this->pageService->resolve($page),
            'lastUpdatedAt' => $this->pageService->lastUpdatedAt($page),
            'sectionKeys' => array_keys($this->pageService->definitions()[$page]['sections']),
            'initialSection' => $this->initialSection($request, $page),
            'noPreview' => ['seo'], // bagian yang tidak tampil di halaman
        ]);
    }

    /** Bagian yang memuat error validasi dibuka otomatis; selain itu dari ?bagian= atau yang pertama. */
    private function initialSection(Request $request, string $page): string
    {
        $sections = $this->pageService->definitions()[$page]['sections'];
        $errorKeys = $request->session()->get('errors')?->keys() ?? [];

        foreach ($sections as $sectionKey => $section) {
            foreach (array_keys($section['fields']) as $field) {
                foreach ($errorKeys as $key) {
                    if ($key === "content.{$field}" || $key === "image_{$field}" || str_starts_with($key, "content.{$field}.")) {
                        return $sectionKey;
                    }
                }
            }
        }

        $requested = $request->query('bagian');

        return is_string($requested) && isset($sections[$requested]) ? $requested : array_key_first($sections);
    }

    public function update(UpdatePageContentRequest $request, string $page): RedirectResponse
    {
        $files = [];
        $removals = [];

        foreach (array_keys($this->pageService->fields($page)) as $key) {
            if ($request->hasFile("image_{$key}")) {
                $files[$key] = $request->file("image_{$key}");
            }

            if ($request->boolean("remove_image_{$key}")) {
                $removals[] = $key;
            }
        }

        try {
            $this->pageService->update($page, $request->validated('content') ?? [], $files, $removals);
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);

            return RedirectHelper::failure('Gagal menyimpan konten halaman.', true);
        }

        // Tetap di bagian yang sedang diedit.
        $section = $request->input('bagian');
        $section = is_string($section) && array_key_exists($section, $this->pageService->definitions()[$page]['sections']) ? $section : null;

        return RedirectHelper::success('admin.pages.edit', 'Konten halaman berhasil disimpan.', array_filter(['page' => $page, 'bagian' => $section]));
    }

    /**
     * Halaman publik dirender dengan isian yang belum disimpan, lalu skrip kecil menyembunyikan
     * bagian lain. Tidak ada yang disimpan.
     */
    public function preview(PreviewPageContentRequest $request, string $page, string $section): Response
    {
        abort_unless($this->pageService->has($page) && isset($this->pageService->definitions()[$page]['sections'][$section]), 404);

        $html = $this->pageService->previewing($page, $request->validated('content') ?? [], fn () => match ($page) {
            'services' => view('web.services', ['categories' => $this->categoryService->published()])->render(),
            default => view('web.'.$page)->render(),
        });

        $isolate = view('admin.pages.preview-isolate', ['section' => $section])->render();
        $html = str_contains($html, '</body>')
            ? substr_replace($html, $isolate, strrpos($html, '</body>'), 0)
            : $html.$isolate;

        return response($html)->header('Content-Type', 'text/html; charset=UTF-8')->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function setDefault(string $page): RedirectResponse
    {
        abort_unless($this->pageService->has($page), 404);

        try {
            $this->pageService->setDefault($page);
        } catch (Throwable $e) {
            report($e);

            return RedirectHelper::failure('Gagal menetapkan setelan default.');
        }

        return RedirectHelper::success('admin.pages.edit', 'Konten tersimpan saat ini dijadikan setelan default.', ['page' => $page]);
    }

    public function clearDefault(string $page): RedirectResponse
    {
        abort_unless($this->pageService->has($page), 404);

        try {
            $cleared = $this->pageService->clearDefault($page);
        } catch (Throwable $e) {
            report($e);

            return RedirectHelper::failure('Gagal menghapus setelan default.');
        }

        $message = $cleared
            ? 'Setelan default kustom dihapus. Tampilan website tidak berubah.'
            : 'Halaman ini sudah memakai setelan default bawaan sistem.';

        return RedirectHelper::success('admin.pages.edit', $message, ['page' => $page]);
    }

    public function reset(string $page): RedirectResponse
    {
        abort_unless($this->pageService->has($page), 404);

        try {
            $this->pageService->reset($page);
        } catch (Throwable $e) {
            report($e);

            return RedirectHelper::failure('Gagal mengembalikan setelan default.');
        }

        return RedirectHelper::success('admin.pages.edit', 'Semua teks dan gambar dikembalikan ke setelan default.', ['page' => $page]);
    }
}
