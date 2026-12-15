<?php

namespace App\Models;

use App\Concerns\HasTranslations;
use App\Enums\OrganizationType;
use Database\Factories\OrganizationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

#[Fillable([
    'name',
    'description_ro',
    'description_en',
    'city',
    'county_id',
    'organization_type',
    'services',
    'website',
    'hours',
    'is_published',
])]
class Organization extends Model implements HasMedia
{
    /** @use HasFactory<OrganizationFactory> */
    use HasFactory;

    use HasTranslations;
    use InteractsWithMedia;

    protected function casts(): array
    {
        return [
            'organization_type' => OrganizationType::class,
            'services' => 'array',
            'is_published' => 'boolean',
        ];
    }

    /** @return BelongsTo<County, $this> */
    public function county(): BelongsTo
    {
        return $this->belongsTo(County::class);
    }

    /**
     * @param  Builder<Organization>  $query
     * @return Builder<Organization>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function getDescriptionAttribute(): ?string
    {
        return $this->getTranslated('description');
    }

    /**
     * @return HasMany<OrganizationLocation, $this>
     */
    public function locations(): HasMany
    {
        return $this->hasMany(OrganizationLocation::class)->orderBy('sort_order')->orderBy('id');
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('logo')->singleFile();
    }

    public function getLogoUrlAttribute(): ?string
    {
        return $this->getFirstMediaUrl('logo') ?: null;
    }
}
