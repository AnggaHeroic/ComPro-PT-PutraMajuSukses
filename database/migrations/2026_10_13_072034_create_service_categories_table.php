<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            // Kosong untuk draft: alamat URL baru dibuat saat diterbitkan.
            $table->string('slug', 120)->nullable()->unique();
            $table->text('description')->nullable();
            $table->string('image_path')->nullable();
            // Kunci ikon dari whitelist; ikon unggahan (icon_image_path) lebih diutamakan.
            $table->string('icon', 40)->nullable();
            $table->string('icon_image_path')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_published')->default(true);
            $table->timestamps();

            $table->index(['is_published', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_categories');
    }
};
