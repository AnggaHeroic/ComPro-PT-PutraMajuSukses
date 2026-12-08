<?php

namespace App\Helpers;

use App\Services\PageContentService;
use Throwable;

class ErrorLayoutHelper
{
    /**
     * Layout untuk halaman error. Navbar dan footer membaca database; bila error itu sendiri berasal
     * dari database (mis. 500), halaman error memakai layout ringkas agar tetap tampil.
     */
    public static function name(): string
    {
        try {
            app(PageContentService::class)->resolve('contact')->image('company_logo');

            return 'layouts.public';
        } catch (Throwable) {
            return 'layouts.error';
        }
    }
}
