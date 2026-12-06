<?php

namespace Database\Seeders;

use App\Models\CmsPage;
use Illuminate\Database\Seeder;

class CmsListingPagesSeeder extends Seeder
{
    /**
     * SEO-only listing pages (no CMS sections). Safe to re-run.
     */
    public function run(): void
    {
        $pages = [
            [
                'slug' => 'clinics',
                'name' => 'Clinics',
                'order' => 7,
                'translations' => [
                    'en' => [
                        'title' => 'Clinics',
                        'meta_description' => 'Browse clinics on Randevu.',
                        'meta_keywords' => 'clinics, medical centers',
                    ],
                    'ar' => [
                        'title' => 'العيادات',
                        'meta_description' => 'تصفح العيادات على رنديفو.',
                        'meta_keywords' => 'عيادات, مراكز طبية',
                    ],
                ],
            ],
            [
                'slug' => 'doctors',
                'name' => 'Doctors',
                'order' => 8,
                'translations' => [
                    'en' => [
                        'title' => 'Doctors',
                        'meta_description' => 'Browse doctors on Randevu.',
                        'meta_keywords' => 'doctors, specialists',
                    ],
                    'ar' => [
                        'title' => 'الأطباء',
                        'meta_description' => 'تصفح الأطباء على رنديفو.',
                        'meta_keywords' => 'أطباء, تخصصات',
                    ],
                ],
            ],
            [
                'slug' => 'social-media',
                'name' => 'Social Media',
                'order' => 9,
                'translations' => [
                    'en' => [
                        'title' => 'Social Media',
                        'meta_description' => 'Follow Randevu on social media.',
                        'meta_keywords' => 'social media, randevu',
                    ],
                    'ar' => [
                        'title' => 'وسائل التواصل الاجتماعي',
                        'meta_description' => 'تابع رنديفو على وسائل التواصل الاجتماعي.',
                        'meta_keywords' => 'وسائل التواصل, رنديفو',
                    ],
                ],
            ],
        ];

        foreach ($pages as $pageData) {
            $translations = $pageData['translations'];
            unset($pageData['translations']);

            $page = CmsPage::withTrashed()->updateOrCreate(
                ['slug' => $pageData['slug']],
                [
                    'name' => $pageData['name'],
                    'is_active' => true,
                    'order' => $pageData['order'],
                    'deleted_at' => null,
                ]
            );

            foreach ($translations as $locale => $translation) {
                $page->translations()->updateOrCreate(
                    ['locale' => $locale],
                    $translation
                );
            }

            $seo = $page->seoMeta()->firstOrCreate(
                [
                    'seoable_id' => $page->id,
                    'seoable_type' => $page->getMorphClass(),
                ],
                [
                    'robots' => 'index,follow',
                    'og_type' => 'website',
                    'is_active' => true,
                ]
            );

            foreach ($translations as $locale => $translation) {
                $seo->translations()->updateOrCreate(
                    ['locale' => $locale],
                    [
                        'meta_title' => $translation['title'],
                        'meta_description' => $translation['meta_description'] ?? null,
                        'meta_keywords' => $translation['meta_keywords'] ?? null,
                    ]
                );
            }
        }
    }
}
