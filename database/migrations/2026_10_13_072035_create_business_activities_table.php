<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_category_id')->constrained()->restrictOnDelete();
            $table->string('name');
            // Kosong untuk draft; unik di dalam satu kategori.
            $table->string('slug', 150)->nullable();
            $table->text('short_description')->nullable();
            $table->text('description')->nullable();
            $table->string('image_path')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_published')->default(true);
            $table->timestamps();

            $table->unique(['service_category_id', 'slug']);
            // Nama indeks dipendekkan karena batas panjang di MySQL.
            $table->index(['service_category_id', 'is_published', 'sort_order'], 'activities_category_published_order_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_activities');
    }
};
