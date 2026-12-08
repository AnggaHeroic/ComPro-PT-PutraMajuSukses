<?php

namespace Tests\Feature\Admin;

use App\Models\ActivityLog;
use App\Models\BusinessActivity;
use App\Models\PageContent;
use App\Models\ServiceCategory;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\PageContentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LastChangedTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->actingAs(User::factory()->create(['name' => 'Admin Uji']));
    }

    private function logFor(string $subject, string $action, string $at, string $who = 'Admin Uji'): void
    {
        [$type, $id] = explode(':', $subject);

        ActivityLog::forceCreate([
            'user_name' => $who, 'action' => $action,
            'subject_type' => $type === 'category' ? ServiceCategory::class : BusinessActivity::class,
            'subject_id' => (int) $id, 'subject_label' => 'Uji', 'created_at' => $at,
        ]);
    }

    public function test_saving_a_category_records_who_and_the_edit_page_shows_it(): void
    {
        $category = ServiceCategory::factory()->create(['name' => 'Kat Info', 'slug' => 'kat-info']);

        $this->put("/admin/categories/{$category->id}", ['name' => 'Kat Info Baru', 'slug' => 'kat-info', 'description' => 'x', 'is_published' => 1]);

        $log = ActivityLog::where('action', 'updated')->sole();
        $this->assertSame([ServiceCategory::class, $category->id], [$log->subject_type, $log->subject_id]);

        $html = $this->get("/admin/categories/{$category->id}/edit")->assertOk()->getContent();
        $this->assertStringContainsString('data-last-changed', $html);
        $this->assertStringContainsString('Terakhir diubah', $html);
        $this->assertMatchesRegularExpression('#oleh\s*<span[^>]*>Admin Uji</span>#', $html);
        $this->assertStringContainsString('yang lalu', $html);
    }

    public function test_a_freshly_created_category_says_created_by_and_a_later_edit_replaces_it(): void
    {
        $this->post('/admin/categories', ['name' => 'Kat Baru Info', 'slug' => 'kat-baru-info', 'description' => 'x', 'is_published' => 1])
            ->assertRedirect();
        $category = ServiceCategory::where('name', 'Kat Baru Info')->sole();

        $this->assertSame($category->id, ActivityLog::where('action', 'created')->sole()->subject_id);

        $html = $this->get("/admin/categories/{$category->id}/edit")->getContent();
        $this->assertMatchesRegularExpression('#Dibuat\s*oleh#', $html);
        $this->assertStringNotContainsString('Terakhir diubah', $html);

        $this->put("/admin/categories/{$category->id}", ['name' => 'Kat Baru Info 2', 'slug' => 'kat-baru-info', 'description' => 'x', 'is_published' => 1]);

        $html = $this->get("/admin/categories/{$category->id}/edit")->getContent();
        $this->assertStringContainsString('Terakhir diubah', $html);
        $this->assertStringNotContainsString('Dibuat', substr($html, strpos($html, 'data-last-changed'), 300));
    }

    public function test_the_activity_edit_page_shows_the_last_change_of_that_activity_only(): void
    {
        $category = ServiceCategory::factory()->create();
        $mine = BusinessActivity::factory()->for($category, 'category')->create(['name' => 'Akt Saya']);
        $other = BusinessActivity::factory()->for($category, 'category')->create(['name' => 'Akt Lain']);
        // Pembuatan lewat factory ikut dicatat trait LogsActivity; uji ini memerlukan riwayat yang kosong.
        ActivityLog::query()->delete();

        $this->logFor("activity:{$other->id}", 'updated', '2026-10-27 10:00:00', 'Admin Lain');
        $this->logFor("activity:{$mine->id}", 'updated', '2026-10-20 08:00:00', 'Admin Saya');

        $html = $this->get("/admin/activities/{$mine->id}/edit")->assertOk()->getContent();

        $this->assertMatchesRegularExpression('#oleh\s*<span[^>]*>Admin Saya</span>#', $html);
        $this->assertStringNotContainsString('Admin Lain', $html);
        // Tooltip memuat tanggal lengkap dalam bahasa Indonesia.
        $this->assertStringContainsString('title="20 Okt 2026, 08:00"', $html);
    }

    public function test_the_latest_change_wins_and_non_change_actions_are_ignored(): void
    {
        $category = ServiceCategory::factory()->create();
        // Pembuatan lewat factory ikut dicatat trait LogsActivity; uji ini memerlukan riwayat yang kosong.
        ActivityLog::query()->delete();

        $this->logFor("category:{$category->id}", 'created', '2026-10-01 08:00:00', 'Pembuat');
        $this->logFor("category:{$category->id}", 'updated', '2026-10-05 08:00:00', 'Pengubah Lama');
        $this->logFor("category:{$category->id}", 'updated', '2026-10-09 08:00:00', 'Pengubah Baru');
        $this->logFor("category:{$category->id}", 'reordered', '2026-10-12 08:00:00', 'Pengurut');

        $this->assertSame('Pengubah Baru', app(ActivityLogService::class)->lastChange($category)->user_name);

        $this->get("/admin/categories/{$category->id}/edit")->assertSee('Pengubah Baru')->assertDontSee('Pengurut')->assertDontSee('Pengubah Lama');
    }

    public function test_without_any_log_the_model_time_is_used_without_a_name(): void
    {
        $category = ServiceCategory::factory()->create();
        // Pembuatan lewat factory ikut dicatat trait LogsActivity; uji ini memerlukan riwayat yang kosong.
        ActivityLog::query()->delete();

        ServiceCategory::whereKey($category->id)->update(['created_at' => now()->subDays(10), 'updated_at' => now()->subDays(3)]);

        $html = $this->get("/admin/categories/{$category->id}/edit")->getContent();

        $this->assertStringContainsString('Terakhir diubah', $html);
        $this->assertStringContainsString('3 hari yang lalu', $html);
        $this->assertStringNotContainsString('oleh', substr($html, strpos($html, 'data-last-changed'), 400));

        // Waktu ubah sama dengan waktu buat: "Dibuat".
        ServiceCategory::whereKey($category->id)->update(['created_at' => now()->subDays(2), 'updated_at' => now()->subDays(2)]);
        $this->assertMatchesRegularExpression('#Dibuat\s*&middot;|Dibuat\s*·#u', html_entity_decode($this->get("/admin/categories/{$category->id}/edit")->getContent()) ?: '');
    }

    public function test_the_page_editor_shows_never_changed_then_who_changed_the_content(): void
    {
        $this->get('/admin/pages/about')->assertOk()->assertSee('Belum pernah diubah (memakai teks bawaan)');

        $payload = ['content' => []];
        foreach (app(PageContentService::class)->fields('about') as $key => $field) {
            if (($field['type'] ?? 'text') !== 'image') {
                $payload['content'][$key] = $field['default'];
            }
        }
        $payload['content']['hero_label'] = 'Profil Uji Info';

        $this->put('/admin/pages/about', $payload)->assertSessionHasNoErrors();

        $log = ActivityLog::where('subject_type', PageContent::class)->where('action', 'updated')->sole();
        $this->assertSame('Tentang Kami', $log->subject_label);

        $html = $this->get('/admin/pages/about')->getContent();
        $this->assertStringContainsString('Terakhir diubah', $html);
        $this->assertMatchesRegularExpression('#oleh\s*<span[^>]*>Admin Uji</span>#', $html);

        // Halaman lain tidak ikut.
        $this->get('/admin/pages/home')->assertSee('Belum pernah diubah (memakai teks bawaan)');
    }

    public function test_renaming_a_page_keeps_its_history(): void
    {
        $this->delete('/admin/pages/about')->assertSessionHas('success');

        config(['page_contents.about.label' => 'Profil Perusahaan']);

        $this->assertNotNull(app(ActivityLogService::class)->lastChange('page:about'));
        $this->assertNull(app(ActivityLogService::class)->lastChange('page:home'));
    }

    public function test_setting_or_clearing_the_default_is_not_a_content_change_but_a_full_reset_is(): void
    {
        $this->post('/admin/pages/about/default')->assertSessionHas('success');
        $this->assertNull(app(ActivityLogService::class)->lastChange('page:about'));

        $this->delete('/admin/pages/about')->assertSessionHas('success');
        $reset = ActivityLog::where('action', 'reset')->sole();
        $this->assertTrue(app(ActivityLogService::class)->lastChange('page:about')->is($reset));
    }

    public function test_deleting_an_item_keeps_the_log_working_and_the_edit_page_of_others_unaffected(): void
    {
        $gone = ServiceCategory::factory()->create(['name' => 'Akan Hilang']);
        $stay = ServiceCategory::factory()->create(['name' => 'Tetap Ada']);
        $this->logFor("category:{$gone->id}", 'updated', '2026-10-01 08:00:00');

        $this->delete("/admin/categories/{$gone->id}")->assertRedirect();

        $this->get("/admin/categories/{$stay->id}/edit")->assertOk()->assertSee('Tetap Ada');
        $this->get('/admin/activity-log?jenis=semua')->assertOk();
    }
}
