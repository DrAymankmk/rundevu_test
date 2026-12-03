<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Traits\HasSeo;

class CmsPage extends Model
{
    use HasFactory, SoftDeletes, HasSeo;

    /** Listing pages that only expose SEO settings (no CMS sections/builder). */
    public const SEO_ONLY_SLUGS = [
        'clinics',
        'doctors',
        'social-media',
    ];

    protected $table = 'cms_pages';

    protected $fillable = [
        'slug',
        'name',
        'is_active',
        'order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function isSeoOnly(): bool
    {
        return in_array($this->slug, self::SEO_ONLY_SLUGS, true);
    }

    /**
     * Get all translations for the page
     */
    public function translations(): HasMany
    {
        return $this->hasMany(CmsPageTranslation::class, 'cms_page_id');
    }

    /**
     * Get all sections for the page
     */
    public function sections(): HasMany
    {
        return $this->hasMany(CmsSection::class, 'cms_page_id');
    }

    /**
     * Get all links for the page (polymorphic)
     */
    public function links()
    {
        return $this->morphMany(CmsLink::class, 'linkable');
    }

    /**
     * Get translation for a specific locale
     */
    public function translation(string $locale = null)
    {
        $locale = $locale ?? app()->getLocale();
        return $this->translations()->where('locale', $locale)->first();
    }

    /**
     * Get translated attribute with fallback
     */
    public function getTranslatedAttribute(string $attribute, string $locale = null, string $fallbackLocale = null)
    {
        $locale = $locale ?? app()->getLocale();
        $fallbackLocale = $fallbackLocale ?? config('app.fallback_locale', 'en');

        $translation = $this->translation($locale);
        
        if ($translation && !empty($translation->$attribute)) {
            return $translation->$attribute;
        }

        // Fallback to default locale
        if ($locale !== $fallbackLocale) {
            $fallbackTranslation = $this->translation($fallbackLocale);
            if ($fallbackTranslation && !empty($fallbackTranslation->$attribute)) {
                return $fallbackTranslation->$attribute;
            }
        }

        return null;
    }

    /**
     * Scope to get only active pages
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to order by the order column
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('order');
    }
}
