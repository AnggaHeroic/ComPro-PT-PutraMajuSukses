<?php

namespace Tests\Feature;

use App\Models\BusinessActivity;
use App\Models\ServiceCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeding_creates_the_admin_and_the_default_catalog_only_once(): void
    {
        config(['admin.account' => ['name' => 'Admin Situs', 'email' => 'admin@example.test', 'password' => 'rahasia-1234']]);

        $this->seed();
        $this->seed();

        $admin = User::sole();
        $this->assertSame('admin@example.test', $admin->email);
        $this->assertTrue(Hash::check('rahasia-1234', $admin->password));
        $this->assertSame(5, ServiceCategory::count());
        $this->assertSame(14, BusinessActivity::count());
    }

    public function test_seeding_without_an_admin_login_in_env_still_fills_the_catalog(): void
    {
        config(['admin.account' => ['name' => 'Admin', 'email' => null, 'password' => null]]);

        $this->seed();

        $this->assertSame(0, User::count());
        $this->assertSame(5, ServiceCategory::count());
    }
}
