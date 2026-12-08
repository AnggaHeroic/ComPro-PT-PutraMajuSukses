<?php

namespace App\Services;

/** Alamat halaman publik untuk sitemap.xml. Hanya kategori dan aktivitas yang terbit yang ikut. */
class SitemapService
{
    public function __construct(private ServiceCategoryService $categoryService) {}

    /** @return list<string> */
    public function urls(): array
    {
        $urls = [route('home'), route('about'), route('services'), route('contact')];
        $categories = $this->categoryService->published()->load(['activities' => fn ($query) => $query->published()]);

        foreach ($categories as $category) {
            $urls[] = route('services.category', $category->slug);

            foreach ($category->activities as $activity) {
                $urls[] = route('services.detail', [$category->slug, $activity->slug]);
            }
        }

        return $urls;
    }
}
