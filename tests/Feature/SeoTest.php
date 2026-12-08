<?php

namespace Tests\Feature;

use App\Models\BusinessActivity;
use App\Models\ServiceCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_sitemap_lists_published_pages_only(): void
    {
        $category = ServiceCategory::factory()->create(['slug' => 'terbit']);
        BusinessActivity::factory()->for($category, 'category')->create(['slug' => 'aktivitas-terbit']);
        BusinessActivity::factory()->for($category, 'category')->create(['slug' => 'aktivitas-draft', 'is_published' => false]);
        ServiceCategory::factory()->create(['slug' => 'kategori-draft', 'is_published' => false]);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee(route('services.detail', ['terbit', 'aktivitas-terbit']), false)
            ->assertDontSee('aktivitas-draft')
            ->assertDontSee('kategori-draft');
    }

    public function test_robots_closes_admin_and_points_to_the_sitemap(): void
    {
        $this->get('/robots.txt')
            ->assertOk()
            ->assertSee('Disallow: /admin')
            ->assertSee('Disallow: /login')
            ->assertSee('Sitemap: '.route('sitemap'));
    }

    public function test_public_pages_carry_canonical_open_graph_and_company_data(): void
    {
        $this->get('/tentang-kami')
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.route('about').'">', false)
            ->assertSee('<meta property="og:title" content="Tentang Kami">', false)
            ->assertSee('"@type":"Organization"', false);
    }

    public function test_catalog_pages_have_their_own_escaped_title_and_description(): void
    {
        $category = ServiceCategory::factory()->create(['slug' => 'kat', 'name' => 'Kategori "Uji"', 'description' => 'Uraian kategori']);
        BusinessActivity::factory()->for($category, 'category')->create(['slug' => 'akt', 'name' => 'Aktivitas Uji', 'short_description' => 'Ringkasan aktivitas']);

        $this->get('/layanan-jasa/kat')
            ->assertSee('<title>Kategori &quot;Uji&quot;</title>', false)
            ->assertSee('<meta property="og:description" content="Uraian kategori">', false);

        $this->get('/layanan-jasa/kat/akt')
            ->assertSee('<title>Aktivitas Uji</title>', false)
            ->assertSee('<meta property="og:description" content="Ringkasan aktivitas">', false);
    }

    public function test_error_pages_have_no_canonical(): void
    {
        $this->get('/halaman-tidak-ada')->assertNotFound()->assertDontSee('rel="canonical"', false);
    }
}
