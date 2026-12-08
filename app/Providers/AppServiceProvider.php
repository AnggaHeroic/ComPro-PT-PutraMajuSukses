<?php

namespace App\Providers;

use App\Listeners\RecordAdminAccess;
use App\Services\ActivityLogService;
use App\Services\BusinessActivityService;
use App\Services\PageContentService;
use App\Services\ServiceCategoryService;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Satu instance per permintaan agar isian pratinjau terbaca oleh navbar, footer, dan halaman.
        $this->app->scoped(PageContentService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Navbar, footer, dan kartu layanan beranda memakai daftar kategori yang sama;
        // query hanya sekali per request.
        $this->app->scoped(
            'nav.categories',
            fn () => app(ServiceCategoryService::class)->navigation()
        );

        // Masuk dan keluar admin dicatat di riwayat aktivitas.
        Event::listen(Login::class, [RecordAdminAccess::class, 'login']);
        Event::listen(Logout::class, [RecordAdminAccess::class, 'logout']);

        // Sidebar admin: jumlah draft sebagai penanda.
        View::composer('components.admin.sidebar', function ($view) {
            $view->with('draftCounts', [
                'categories' => app(ServiceCategoryService::class)->draftCount(),
                'activities' => app(BusinessActivityService::class)->draftCount(),
            ]);
        });

        View::composer(['components.ui.application-logo', 'components.ui.favicon'], fn ($view) => $view->with('info', app(PageContentService::class)->resolve('contact')));
        View::composer('components.admin.last-changed', fn ($view) => $view->with('log', app(ActivityLogService::class)->lastChange($view->getData()['subject'])));

        View::composer('web.home', fn ($view) => $view->with(['content' => app(PageContentService::class)->resolve('home'), 'contact' => app(PageContentService::class)->resolve('contact')]));
        View::composer('web.services', fn ($view) => $view->with('content', app(PageContentService::class)->resolve('services')));
        View::composer('web.contact', fn ($view) => $view->with('content', app(PageContentService::class)->resolve('contact')));
        View::composer('web.about', fn ($view) => $view->with('content', app(PageContentService::class)->resolve('about')));

        // Logo, deskripsi footer, dan data kontak dikelola dari menu Kontak Kami.
        View::composer(['components.web.navbar', 'components.web.footer', 'components.web.seo-meta', 'components.web.organization-schema'], function ($view) {
            // Disimpan di request agar ketiganya berbagi satu query.
            if (! request()->attributes->has('siteInfo')) {
                request()->attributes->set('siteInfo', app(PageContentService::class)->resolve('contact'));
            }

            $view->with('siteInfo', request()->attributes->get('siteInfo'));
        });

        // Didaftarkan setelah composer di atas karena memakai $siteInfo yang disiapkannya.
        View::composer('components.web.organization-schema', function ($view) {
            $view->with('schema', app(PageContentService::class)->organizationSchema($view->getData()['siteInfo']));
        });

        View::composer(['components.web.navbar', 'components.web.footer', 'web.home'], function ($view) {
            $view->with('navCategories', app('nav.categories'));
        });
    }
}
