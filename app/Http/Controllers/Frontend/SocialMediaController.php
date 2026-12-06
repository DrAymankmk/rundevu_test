<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Services\Seo\SeoResolver;

class SocialMediaController extends Controller
{
    public function __construct(private SeoResolver $seoResolver)
    {
    }

    public function index()
    {
        $platforms = website_social_platforms();
        $storePlatforms = website_store_platforms();

        $seo = $this->seoResolver->resolveForCmsSlug(
            'social-media',
            'frontend.social',
            __('main.social_media')
        );
        $seo['description'] = $seo['description'] !== ''
            ? $seo['description']
            : __('main.social_media_page_subtitle');
        $seo['og']['description'] = $seo['og']['description'] ?? $seo['description'];
        $seo['twitter']['description'] = $seo['twitter']['description'] ?? $seo['description'];

        return view('frontend.pages.social.index', compact('platforms', 'storePlatforms', 'seo'));
    }
}
