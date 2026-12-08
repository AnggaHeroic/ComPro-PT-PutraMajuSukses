<?php

namespace App\Models;

use App\Helpers\CategoryIconHelper;
use App\Models\Concerns\LogsActivity;
use App\Models\Concerns\ResolvesImageUrl;
use Database\Factories\ServiceCategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug', 'description', 'image_path', 'icon', 'icon_image_path', 'sort_order', 'is_published'])]
class ServiceCategory extends Model
{
    /** @use HasFactory<ServiceCategoryFactory> */
    use HasFactory, LogsActivity, ResolvesImageUrl;

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_published' => 'boolean',
        ];
    }

    public function activities(): HasMany
    {
        return $this->hasMany(BusinessActivity::class)->ordered();
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    protected function imageUrl(): Attribute
    {
        return Attribute::get(fn () => $this->resolveImageUrl($this->image_path));
    }

    protected function iconImageUrl(): Attribute
    {
        return Attribute::get(fn () => $this->resolveImageUrl($this->icon_image_path));
    }

    /**
     * Kunci ikon whitelist yang dipakai bila tidak ada ikon kustom.
     */
    protected function resolvedIcon(): Attribute
    {
        return Attribute::get(
            fn () => CategoryIconHelper::isValid($this->icon) ? $this->icon : CategoryIconHelper::forSlug($this->slug)
        );
    }

    public function activityFieldLabels(): array
    {
        return [
            'name' => 'Nama', 'slug' => 'Alamat URL', 'description' => 'Deskripsi', 'image_path' => 'Gambar',
            'icon' => 'Ikon', 'icon_image_path' => 'Ikon kustom', 'is_published' => 'Status',
        ];
    }

    public function activityContext(string $event): array
    {
        return $event === 'created' ? ['status' => $this->statusLabel()] : [];
    }

    private function statusLabel(): string
    {
        return $this->is_published ? 'Terbit' : 'Draft';
    }
}
