<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use App\Models\Concerns\ResolvesImageUrl;
use Database\Factories\BusinessActivityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'service_category_id', 'name', 'slug', 'short_description',
    'description', 'image_path', 'sort_order', 'is_published',
])]
class BusinessActivity extends Model
{
    /** @use HasFactory<BusinessActivityFactory> */
    use HasFactory, LogsActivity, ResolvesImageUrl;

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_published' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class, 'service_category_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(ActivityImage::class)->ordered();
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

    public function activityFieldLabels(): array
    {
        return [
            'service_category_id' => 'Kategori', 'name' => 'Nama', 'slug' => 'Alamat URL',
            'short_description' => 'Deskripsi singkat', 'description' => 'Deskripsi detail', 'image_path' => 'Gambar',
            'is_published' => 'Status',
        ];
    }

    public function activityContext(string $event): array
    {
        $context = ['category' => (string) $this->category()->value('name')];

        return $event === 'created' ? [...$context, 'status' => $this->statusLabel()] : $context;
    }

    private function statusLabel(): string
    {
        return $this->is_published ? 'Terbit' : 'Draft';
    }
}
