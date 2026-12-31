<?php


use App\Events\Notify;
use App\Models\CmsLanguage;
use App\Models\Clinic;
use App\Models\Language;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

use Illuminate\Support\Facades\Artisan;

Route::get('/sitemap.xml', 'SitemapController@index')->name('sitemap');
Route::get('/sitemap-{locale}.xml', 'SitemapController@locale')
    ->where('locale', 'en|ar')
    ->name('sitemap.locale');
Route::get('/robots.txt', 'SeoFilesController@robots')->name('robots');
Route::get('/.well-known/assetlinks.json', function () {
    $path = public_path('.well-known/assetlinks.json');

    abort_unless(file_exists($path), 404);

    return response()->file($path, ['Content-Type' => 'application/json']);
})->name('assetlinks');
Route::get('/.well-known/apple-app-site-association', function () {
    $path = public_path('.well-known/apple-app-site-association');

    abort_unless(file_exists($path), 404);

    return response()->file($path, ['Content-Type' => 'application/json']);
})->name('apple-app-site-association');
Route::get('/clear', function () {
//    Artisan::call('optimize:clear');
    Artisan::call('config:clear');
    Artisan::call('cache:clear');
    Artisan::call('route:clear');
    Artisan::call('view:clear');

    return 'cleared';
});
// Restore Roles & Permissions grants to a clinic role (password: AUTHZ_RECOVERY_PASSWORD; 404 when unset).
Route::get('/authz-recovery', [\App\Http\Controllers\AuthzRecoveryController::class, 'show'])->name('authz-recovery');
Route::post('/authz-recovery/unlock', [\App\Http\Controllers\AuthzRecoveryController::class, 'unlock'])->name('authz-recovery.unlock')->middleware('throttle:5,1');
Route::post('/authz-recovery/grant', [\App\Http\Controllers\AuthzRecoveryController::class, 'grant'])->name('authz-recovery.grant')->middleware('throttle:20,1');
Route::post('/authz-recovery/lock', [\App\Http\Controllers\AuthzRecoveryController::class, 'lock'])->name('authz-recovery.lock');
Route::get('/privacy-policy', function () {
    $setting = \App\Models\Setting::where('settings_type', 'privacy')->where('app_type', 1)->firstOrFail();

    return view('privacy-policy', compact('setting'));
})->name('privacy-policy');
Route::get('/update-privacy-policy', function () {
    Artisan::call('migrate', [
        '--path' => 'database/migrations/2026_10_31_000001_update_privacy_policy_settings_content.php',
        '--force' => true,
    ]);

    return nl2br(Artisan::output());
});
Route::get('/update-doctor-degrees', function () {
    Artisan::call('migrate', [
        '--path' => 'database/migrations/2026_10_25_000001_update_doctor_degrees_fixed_titles.php',
        '--force' => true,
    ]);

    return nl2br(Artisan::output());
});
Route::get('/allow-shared-blog-translation-slugs-per-locale', function () {
    $exitCode = Artisan::call('migrate', [
        '--path' => 'database/migrations/2026_11_09_000003_allow_shared_blog_translation_slugs_per_locale.php',
        '--force' => true,
    ]);

    return response(Artisan::output(), $exitCode === 0 ? 200 : 500)
        ->header('Content-Type', 'text/plain; charset=UTF-8');
});

Route::get('/pusher', function () {
//    return view('pusher.pusher');

    $data = [
        'title' => $request->title ?? 'New Notification',
        'message' => $request->message ?? 'Hello from Takafoul!',
        'time' => now()->toDateTimeString(),
    ];

    event(new Notify($data));
    broadcast(new Notify($data));
    return response()->json([
        'success' => true,
        'message' => 'Notification sent successfully.',
    ]);

});

Route::get('test', function () {
    event(new App\Events\StatusLiked('Someone'));
    return "Event has been sent!";
});


Route::get('/changeLanguageAdmin/{lang}', function ($lang) {
    $languages = Language::where('status', 1)->get()->toArray();
    $lang_codes = array_column($languages, 'code');
    if (!in_array($lang, $lang_codes)) {
        $lang = 'en';
    }
//    if (auth()->user()) {
//        $user = auth()->user();
//        $user->lang = $lang;
//        $user->save();
//    }
    if (session()->has('lang')) {
        session()->forget('lang');
    }
    session()->put('lang', $lang);


    App::setLocale($lang);
    // Session
    session()->put('lang', $lang);

    session(['lang' => $lang]);
    app()->setLocale($lang);

    return back();
});

// Route::get('/', function () {
//     return view('welcome');
// });

$frontendReservedSlugs = 'about|services|faq|subscription|contact|blog|clinics|doctors|social-media|language|register|terms|clear|pusher|test|sitemap\.xml';

$registerFrontendRoutes = function (bool $arabicBlogFlat = false) use ($frontendReservedSlugs) {
    Route::get('/', 'HomeController@index')->name('home');
    Route::get('/about', 'AboutController@index')->name('about');
    Route::get('/services', 'ServiceController@index')->name('services');
    Route::get('/faq', 'FaqController@index')->name('faq');
    Route::get('/subscription', 'SubscriptionController@index')->name('subscription');
    Route::post('/subscription/register', 'SubscriptionController@registerClinic')->name('subscription.register');
    Route::get('/contact', 'ContactController@index')->name('contact');
    Route::get('/blog', 'BlogController@index')->name('blog');
    Route::get('/blog/load-more', 'BlogController@loadMore')->name('blog.load-more');
    if (! $arabicBlogFlat) {
        Route::get('/blog/{slug}', 'BlogController@show')->name('blog.show');
    }
    Route::get('/clinics', 'ClinicsController@index')->name('clinics');
    Route::get('/clinics/{clinic}', 'ClinicsController@show')->name('clinics.show')->where('clinic', '^[\p{L}\p{N}\-_]+$');
    Route::get('/doctors', 'DoctorsController@index')->name('doctors');
    Route::get('/doctors/{doctor}', 'DoctorsController@show')->name('doctors.show')->where('doctor', '^[\p{L}\p{N}\-_]+$');    Route::get('/social-media', 'SocialMediaController@index')->name('social');
    Route::post('/book-demo', 'ContactController@bookDemo')->name('book_demo');
    Route::post('/contact', 'ContactController@submitContact')->name('contact.submit');

    if ($arabicBlogFlat) {
        // Legacy: /ar/blog/{slug} → /ar/{slug}
        Route::get('/blog/{slug}', function (string $slug) {
            return redirect()->to(frontend_route('frontend.blog.show', $slug, true, 'ar'), 301);
        })->where('slug', '^[\p{L}\p{N}\-_]+$');

        // Arabic blog details: /ar/{arabic_slug}
        Route::get('/{slug}', 'BlogController@show')
            ->name('blog.show')
            ->where('slug', '^(?!' . $frontendReservedSlugs . ')[\p{L}\p{N}\-_]+$');
    }
};

// English (default): unprefixed URLs — /about, /blog/{english_slug}
Route::group(['namespace' => 'Frontend', 'middleware' => ['setlocale', 'log.website.visit'], 'as' => 'frontend.'], function () use ($registerFrontendRoutes) {
    $registerFrontendRoutes(false);
});

// Arabic: /ar prefix — /ar/about, blog details at /ar/{arabic_slug}
Route::group(['namespace' => 'Frontend', 'prefix' => 'ar', 'middleware' => ['setlocale', 'log.website.visit'], 'as' => 'frontend.ar.'], function () use ($registerFrontendRoutes) {
    $registerFrontendRoutes(true);
});

Route::post('website-visit-logs/beacon', 'Frontend\WebsiteVisitLogBeaconController@store')
    ->middleware(['setlocale', 'throttle:60,1'])
    ->name('website-visit-logs.beacon');

Route::post('website-visit-logs/bootstrap', 'Frontend\WebsiteVisitLogBootstrapController@store')
    ->middleware(['setlocale', 'throttle:60,1'])
    ->name('website-visit-logs.bootstrap');

Route::get('csrf-token', 'Frontend\CsrfTokenController')
    ->middleware(['setlocale', 'throttle:60,1'])
    ->name('frontend.csrf');

// Legacy language switch route (rewrites current path to /ar/... or unprefixed)
Route::get('language/{lang}', function (string $lang) {
    return redirect()->to(frontend_language_url($lang));
})->middleware('setlocale')->name('frontend.language.switch');

Route::post('register', 'RegisterController@register')->name('register');


Route::get('terms', 'AdminPanel\SettingController@terms')->name('terms');

Route::group(['namespace' => 'AdminPanel', 'prefix' => 'admin'], function () {

    Route::get('login', 'LoginController@form_login')->name('admin.login');

    Route::post('login', 'LoginController@login');


});


Route::group(["middleware" => ["auth", "account.active", "setlocale", "log.activity"], 'prefix' => 'admin', 'namespace' => 'AdminPanel'], function () {


    Route::get('maintenance/add-clinic-slugs', function () {
        $columnAdded = false;
        $updatedCount = 0;
        $uniqueIndexAdded = false;
        $parentForeignKeys = [
            [
                'table' => 'customers',
                'constraint' => 'customers_clinic_id_foreign',
                'column' => 'clinic_id',
            ],
            [
                'table' => 'sale_invoices',
                'constraint' => 'sale_invoices_clinic_id_foreign',
                'column' => 'clinic_id',
            ],
            [
                'table' => 'patient_sale_invoices',
                'constraint' => 'patient_sale_invoices_clinic_id_foreign',
                'column' => 'clinic_id',
            ],
            [
                'table' => 'stores',
                'constraint' => 'stores_clinic_id_foreign',
                'column' => 'clinic_id',
            ],
            [
                'table' => 'suppliers',
                'constraint' => 'suppliers_clinic_id_foreign',
                'column' => 'clinic_id',
            ],
        ];
        $droppedParentForeignKeys = [];

        $foreignKeyExists = function (string $table, string $constraint): bool {
            return DB::table('information_schema.TABLE_CONSTRAINTS')
                ->where('CONSTRAINT_SCHEMA', DB::getDatabaseName())
                ->where('TABLE_NAME', $table)
                ->where('CONSTRAINT_NAME', $constraint)
                ->where('CONSTRAINT_TYPE', 'FOREIGN KEY')
                ->exists();
        };

        $dropParentForeignKeys = function () use ($parentForeignKeys, $foreignKeyExists, &$droppedParentForeignKeys) {
            foreach ($parentForeignKeys as $foreignKey) {
                if (! $foreignKeyExists($foreignKey['table'], $foreignKey['constraint'])) {
                    continue;
                }

                DB::statement(sprintf(
                    'ALTER TABLE `%s` DROP FOREIGN KEY `%s`',
                    $foreignKey['table'],
                    $foreignKey['constraint']
                ));

                $droppedParentForeignKeys[] = $foreignKey;
            }
        };

        $restoreParentForeignKeys = function () use (&$droppedParentForeignKeys, $foreignKeyExists) {
            foreach ($droppedParentForeignKeys as $foreignKey) {
                if ($foreignKeyExists($foreignKey['table'], $foreignKey['constraint'])) {
                    continue;
                }

                DB::statement(sprintf(
                    'ALTER TABLE `%s` ADD CONSTRAINT `%s` FOREIGN KEY (`%s`) REFERENCES `clinics` (`parent_id`) ON DELETE CASCADE ON UPDATE CASCADE',
                    $foreignKey['table'],
                    $foreignKey['constraint'],
                    $foreignKey['column']
                ));
            }
        };

        if (! Schema::hasColumn('clinics', 'slug')) {
            $dropParentForeignKeys();

            try {
                DB::statement('ALTER TABLE `clinics` ADD COLUMN `slug` VARCHAR(255) NULL');
            } finally {
                $restoreParentForeignKeys();
            }

            $columnAdded = true;
        }

        $usedSlugs = [];

        Clinic::query()
            ->orderBy('id')
            ->get(['id', 'name', 'slug'])
            ->each(function (Clinic $clinic) use (&$updatedCount, &$usedSlugs) {
                $currentSlug = trim((string) $clinic->slug);

                if ($currentSlug !== '' && ! isset($usedSlugs[$currentSlug])) {
                    $usedSlugs[$currentSlug] = true;
                    return;
                }

                $clinic->forceFill([
                    'slug' => Clinic::uniqueSlug($clinic->name ?: $currentSlug ?: ('clinic-'.$clinic->id), $clinic->id),
                ])->saveQuietly();

                $usedSlugs[$clinic->slug] = true;
                $updatedCount++;
            });

        $indexExists = DB::table('information_schema.STATISTICS')
            ->where('TABLE_SCHEMA', DB::getDatabaseName())
            ->where('TABLE_NAME', 'clinics')
            ->where('INDEX_NAME', 'clinics_slug_unique')
            ->exists();

        if (! $indexExists) {
            $dropParentForeignKeys();

            try {
                DB::statement('ALTER TABLE `clinics` ADD UNIQUE INDEX `clinics_slug_unique` (`slug`)');
            } finally {
                $restoreParentForeignKeys();
            }

            $uniqueIndexAdded = true;
        }

        return response()->json([
            'success' => true,
            'column_added' => $columnAdded,
            'updated_clinics' => $updatedCount,
            'unique_index_added' => $uniqueIndexAdded,
            'temporarily_dropped_parent_foreign_keys' => array_column($droppedParentForeignKeys, 'constraint'),
        ]);
    })->name('maintenance.add-clinic-slugs');

    Route::get('maintenance/fill-clinic-slug-en', function () {
        $updatedCount = 0;

        Clinic::query()
            ->orderBy('id')
            ->get(['id', 'name', 'slug', 'slug_en'])
            ->each(function (Clinic $clinic) use (&$updatedCount) {
                if (filled($clinic->slug_en)) {
                    return;
                }

                $source = filled($clinic->slug)
                    ? (string) $clinic->slug
                    : (string) ($clinic->name ?: ('clinic-'.$clinic->id));

                $clinic->forceFill([
                    'slug_en' => Clinic::uniqueSlug($source, $clinic->id, 'en'),
                ])->saveQuietly();

                $updatedCount++;
            });

        $hasUnique = collect(DB::select("SHOW INDEX FROM clinics WHERE Column_name = 'slug_en' AND Non_unique = 0"))
            ->isNotEmpty();

        return response()->json([
            'success' => true,
            'updated_clinics' => $updatedCount,
            'has_unique_slug_en_index' => $hasUnique,
        ]);
    })->name('maintenance.fill-clinic-slug-en');

    Route::get('maintenance/clinic-schema-debug', function () {
        $database = DB::getDatabaseName();

        return response()->json([
            'foreign_keys_on_clinics' => DB::table('information_schema.KEY_COLUMN_USAGE')
                ->select([
                    'TABLE_NAME',
                    'COLUMN_NAME',
                    'CONSTRAINT_NAME',
                    'REFERENCED_TABLE_NAME',
                    'REFERENCED_COLUMN_NAME',
                ])
                ->where('TABLE_SCHEMA', $database)
                ->where(function ($query) {
                    $query->where('TABLE_NAME', 'clinics')
                        ->orWhere('REFERENCED_TABLE_NAME', 'clinics');
                })
                ->whereNotNull('REFERENCED_TABLE_NAME')
                ->orderBy('TABLE_NAME')
                ->orderBy('COLUMN_NAME')
                ->get(),
            'clinics_indexes' => DB::table('information_schema.STATISTICS')
                ->select([
                    'INDEX_NAME',
                    'COLUMN_NAME',
                    'NON_UNIQUE',
                    'SEQ_IN_INDEX',
                ])
                ->where('TABLE_SCHEMA', $database)
                ->where('TABLE_NAME', 'clinics')
                ->orderBy('INDEX_NAME')
                ->orderBy('SEQ_IN_INDEX')
                ->get(),
        ]);
    })->name('maintenance.clinic-schema-debug');

    Route::get('maintenance/seed-cms-listing-pages', function () {
        $exitCode = Artisan::call('db:seed', [
            '--class' => \Database\Seeders\CmsListingPagesSeeder::class,
            '--force' => true,
        ]);

        return response(Artisan::output(), $exitCode === 0 ? 200 : 500)
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    })->name('maintenance.seed-cms-listing-pages');

    Route::get('maintenance/seed-doctor-ratings', function () {
        $now = now();
        $userId = DB::table('users')->value('id');

        if (! $userId) {
            return response()->json([
                'success' => false,
                'message' => 'No users found. Doctor ratings were not seeded.',
            ], 422);
        }

        $createdReservations = 0;
        $createdRatings = 0;
        $updatedRatings = 0;
        $seededComments = ['Seeded doctor rating', 'Auto generated rating'];

        DB::transaction(function () use ($now, $userId, $seededComments, &$createdReservations, &$createdRatings, &$updatedRatings) {
            $doctors = DB::table('clinics')
                ->where('app_type', 3)
                ->select('id', 'parent_id')
                ->get();

            foreach ($doctors as $doctor) {
                $reservation = DB::table('reservations')
                    ->where('doctor_id', $doctor->id)
                    ->select('id', 'clinic_id', 'user_id')
                    ->latest('id')
                    ->first();

                if (! $reservation) {
                    $clinicId = $doctor->parent_id ?: $doctor->id;
                    $reservationId = DB::table('reservations')->insertGetId([
                        'booking_number' => random_int(100000000, 999999999),
                        'user_id' => $userId,
                        'parent_id' => $userId,
                        'doctor_id' => $doctor->id,
                        'clinic_id' => $clinicId,
                        'date' => $now->toDateString(),
                        'appointment' => '12:00',
                        'status_id' => 6,
                        'payment_status' => 1,
                        'booking_flow' => 'instant',
                        'payment_method' => 'cash',
                        'financial_cycle_date' => $now->copy()->startOfMonth()->toDateString(),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);

                    $reservation = (object) [
                        'id' => $reservationId,
                        'clinic_id' => $clinicId,
                        'user_id' => $userId,
                    ];

                    $createdReservations++;
                }

                $ratingValue = random_int(4, 5);
                $existingSeededRating = DB::table('reservation_rates')
                    ->where('doctor_id', $doctor->id)
                    ->whereIn('comment', $seededComments)
                    ->latest('id')
                    ->first();

                if ($existingSeededRating) {
                    DB::table('reservation_rates')
                        ->where('id', $existingSeededRating->id)
                        ->update([
                            'clinic_id' => $reservation->clinic_id,
                            'reservation_id' => $reservation->id,
                            'user_id' => $reservation->user_id,
                            'comment' => 'Seeded doctor rating',
                            'rate_value' => $ratingValue,
                            'updated_at' => $now,
                        ]);

                    $updatedRatings++;
                    continue;
                }

                DB::table('reservation_rates')->insert([
                    'clinic_id' => $reservation->clinic_id,
                    'doctor_id' => $doctor->id,
                    'reservation_id' => $reservation->id,
                    'user_id' => $reservation->user_id,
                    'comment' => 'Seeded doctor rating',
                    'rate_value' => $ratingValue,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                $createdRatings++;
            }
        });

        $ratings = DB::table('clinics')
            ->leftJoin('reservation_rates', function ($join) {
                $join->on('reservation_rates.doctor_id', '=', 'clinics.id')
                    ->whereNotNull('reservation_rates.comment');
            })
            ->where('clinics.app_type', 3)
            ->groupBy('clinics.id', 'clinics.name')
            ->select(
                'clinics.id',
                'clinics.name',
                DB::raw('COUNT(reservation_rates.id) as rate_count'),
                DB::raw('ROUND(AVG(reservation_rates.rate_value), 1) as rate')
            )
            ->orderBy('clinics.id')
            ->get();

        return response()->json([
            'success' => true,
            'created_ratings' => $createdRatings,
            'updated_ratings' => $updatedRatings,
            'created_reservations' => $createdReservations,
            'ratings' => $ratings,
        ]);
    })->name('maintenance.seed-doctor-ratings');



// cms routes
    Route::group(['namespace' => 'CMS', 'prefix' => 'cms', 'as' => 'cms.', 'middleware' => ['permission:cms.pages.view|cms.view|cms.pages.manage']], function () {
        Route::get('pages', 'CmsPageController@index')->name('pages.index');
        Route::get('pages/data', 'CmsPageController@data')->name('pages.data');
        Route::get('pages/create', 'CmsPageController@create')->name('pages.create')->middleware('permission:cms.create|cms.pages.manage');
        Route::post('pages', 'CmsPageController@store')->name('pages.store')->middleware('permission:cms.create|cms.pages.manage');
        Route::get('pages/{id}', 'CmsPageController@show')->name('pages.show');
        Route::get('pages/{id}/edit', 'CmsPageController@edit')->name('pages.edit')->middleware('permission:cms.update|cms.pages.manage');
        Route::get('pages/{id}/seo', 'CmsPageController@seoEdit')->name('pages.seo.edit')->middleware('permission:cms.update|cms.pages.manage');
        Route::post('pages/{id}/seo', 'CmsPageController@seoUpdate')->name('pages.seo.update')->middleware('permission:cms.update|cms.pages.manage');
        Route::put('pages/{id}', 'CmsPageController@update')->name('pages.update')->middleware('permission:cms.update|cms.pages.manage');
        Route::delete('pages/{page}', 'CmsPageController@destroy')->name('pages.destroy')->middleware('permission:cms.delete|cms.pages.manage');
        Route::post('pages/{page}/toggle-status', 'CmsPageController@toggleStatus')->name('pages.toggleStatus')->middleware('permission:cms.update|cms.pages.manage');
    });

    Route::group(['namespace' => 'CMS', 'prefix' => 'cms', 'as' => 'cms.', 'middleware' => ['permission:cms.builder.manage']], function () {
        Route::get('pages/builder/create', 'CmsPageBuilderController@create')->name('pages.builder.create');
        Route::post('pages/builder', 'CmsPageBuilderController@store')->name('pages.builder.store');
        Route::get('pages/{id}/builder', 'CmsPageBuilderController@edit')->name('pages.builder.edit');
        Route::put('pages/{id}/builder', 'CmsPageBuilderController@update')->name('pages.builder.update');
    });

// cms sections
    Route::group(['namespace' => 'CMS', 'prefix' => 'cms', 'as' => 'cms.', 'middleware' => ['permission:cms.sections.manage']], function () {
        Route::get('sections', 'CmsSectionController@index')->name('sections.index');
        Route::get('sections/data', 'CmsSectionController@data')->name('sections.data');
        Route::get('sections/create', 'CmsSectionController@create')->name('sections.create');
        Route::post('sections', 'CmsSectionController@store')->name('sections.store');
        Route::get('sections/{id}', 'CmsSectionController@show')->name('sections.show');
        Route::get('sections/{id}/edit', 'CmsSectionController@edit')->name('sections.edit');
        Route::put('sections/{id}', 'CmsSectionController@update')->name('sections.update');
    });


// cms items
    Route::group(['namespace' => 'CMS', 'prefix' => 'cms', 'as' => 'cms.', 'middleware' => ['permission:cms.items.manage']], function () {
        Route::get('items', 'CmsItemController@index')->name('items.index');
        Route::get('items/data', 'CmsItemController@data')->name('items.data');
        Route::get('items/create', 'CmsItemController@create')->name('items.create');
        Route::post('items', 'CmsItemController@store')->name('items.store');
        Route::get('items/{id}', 'CmsItemController@show')->name('items.show');
        Route::get('items/{id}/edit', 'CmsItemController@edit')->name('items.edit');
        Route::put('items/{id}', 'CmsItemController@update')->name('items.update');
    });

// cms media
    Route::group(['namespace' => 'CMS', 'prefix' => 'cms', 'as' => 'cms.', 'middleware' => ['permission:cms.media.manage']], function () {
        Route::get('media', 'MediaController@index')->name('media.index');
        Route::get('media/data', 'MediaController@data')->name('media.data');
        Route::get('media/collections', 'MediaController@getCollections')->name('media.collections');
        Route::post('media/bulk-delete', 'MediaController@bulkDestroy')->name('media.bulk-delete');
        Route::get('media/create', 'MediaController@create')->name('media.create');
        Route::post('media', 'MediaController@store')->name('media.store');
        Route::put('media/{id}', 'MediaController@update')->name('media.update');
        Route::delete('media/{id}', 'MediaController@destroy')->name('media.destroy');
    });

    Route::middleware('permission:website_media.view')->group(function () {
        Route::get('website-media', 'FrontendMediaController@index')->name('website-media.index');
        Route::get('website-media/data', 'FrontendMediaController@data')->name('website-media.data');
        Route::post('website-media/update', 'FrontendMediaController@update')->name('website-media.update')->middleware('permission:website_media.update');
        Route::post('website-media/convert', 'FrontendMediaController@convert')->name('website-media.convert')->middleware('permission:website_media.update');
    });

    Route::middleware('permission:website_links.view')->group(function () {
        Route::get('website-links', 'WebsiteLinkController@index')->name('website-links.index');
        Route::get('website-links/create', 'WebsiteLinkController@create')->name('website-links.create')->middleware('permission:website_links.create');
        Route::post('website-links', 'WebsiteLinkController@store')->name('website-links.store')->middleware('permission:website_links.create');
        Route::get('website-links/{id}/edit', 'WebsiteLinkController@edit')->name('website-links.edit')->middleware('permission:website_links.update');
        Route::put('website-links/{id}', 'WebsiteLinkController@update')->name('website-links.update')->middleware('permission:website_links.update');
        Route::delete('website-links/{id}', 'WebsiteLinkController@destroy')->name('website-links.destroy')->middleware('permission:website_links.delete');
        Route::post('website-links/{id}/toggle-status', 'WebsiteLinkController@toggleStatus')->name('website-links.toggle-status')->middleware('permission:website_links.update');
    });

    Route::middleware('permission:sitemap_links.view')->group(function () {
        Route::get('sitemap-links', 'SitemapLinkController@index')->name('sitemap-links.index');
        Route::get('sitemap-links/create', 'SitemapLinkController@create')->name('sitemap-links.create')->middleware('permission:sitemap_links.create');
        Route::post('sitemap-links', 'SitemapLinkController@store')->name('sitemap-links.store')->middleware('permission:sitemap_links.create');
        Route::get('sitemap-links/{id}/edit', 'SitemapLinkController@edit')->name('sitemap-links.edit')->middleware('permission:sitemap_links.update');
        Route::put('sitemap-links/{id}', 'SitemapLinkController@update')->name('sitemap-links.update')->middleware('permission:sitemap_links.update');
        Route::delete('sitemap-links/{id}', 'SitemapLinkController@destroy')->name('sitemap-links.destroy')->middleware('permission:sitemap_links.delete');
        Route::post('sitemap-links/{id}/toggle-status', 'SitemapLinkController@toggleStatus')->name('sitemap-links.toggle-status')->middleware('permission:sitemap_links.update');
    });

    Route::middleware('permission:website_visit_logs.view')->group(function () {
        Route::get('website-visit-logs', 'WebsiteVisitLogController@index')->name('website-visit-logs.index');
        Route::get('website-visit-logs/data', 'WebsiteVisitLogController@data')->name('website-visit-logs.data');
        Route::get('website-visit-logs/stats', 'WebsiteVisitLogController@stats')->name('website-visit-logs.stats');
        Route::get('website-visit-logs/{id}', 'WebsiteVisitLogController@show')->name('website-visit-logs.show');
    });
    Route::middleware('permission:website_visit_logs.delete')->group(function () {
        Route::post('website-visit-logs/bulk-delete', 'WebsiteVisitLogController@bulkDestroy')->name('website-visit-logs.bulk-delete');
        Route::delete('website-visit-logs/{id}', 'WebsiteVisitLogController@destroy')->name('website-visit-logs.destroy');
    });

// cms links
    Route::group(['namespace' => 'CMS', 'prefix' => 'cms', 'as' => 'cms.', 'middleware' => ['permission:cms.links.manage']], function () {
        Route::get('links', 'CmsLinkController@index')->name('links.index');
        Route::get('links/data', 'CmsLinkController@data')->name('links.data');
        Route::get('links/create', 'CmsLinkController@create')->name('links.create');
        Route::post('links', 'CmsLinkController@store')->name('links.store');
        Route::get('links/{id}', 'CmsLinkController@show')->name('links.show');
        Route::get('links/{id}/edit', 'CmsLinkController@edit')->name('links.edit');
        Route::put('links/{id}', 'CmsLinkController@update')->name('links.update');
        Route::delete('links/{id}', 'CmsLinkController@destroy')->name('links.destroy');
        Route::post('links/{id}/toggle-status', 'CmsLinkController@toggleStatus')->name('links.toggleStatus');
    });

    // blog module
    Route::group(['namespace' => 'Blog', 'prefix' => 'blog', 'as' => 'blog.'], function () {
        Route::middleware('permission:blog_categories.view')->group(function () {
            Route::get('categories', 'BlogCategoryController@index')->name('categories.index');
            Route::get('categories/data', 'BlogCategoryController@data')->name('categories.data');
            Route::get('categories/create', 'BlogCategoryController@create')->name('categories.create')->middleware('permission:blog_categories.create');
            Route::post('categories', 'BlogCategoryController@store')->name('categories.store')->middleware('permission:blog_categories.create');
            Route::get('categories/{id}/edit', 'BlogCategoryController@edit')->name('categories.edit')->middleware('permission:blog_categories.update');
            Route::put('categories/{id}', 'BlogCategoryController@update')->name('categories.update')->middleware('permission:blog_categories.update');
            Route::delete('categories/{id}', 'BlogCategoryController@destroy')->name('categories.destroy')->middleware('permission:blog_categories.delete');
            Route::post('categories/{id}/toggle-status', 'BlogCategoryController@toggleStatus')->name('categories.toggleStatus')->middleware('permission:blog_categories.update');
        });

        Route::middleware('permission:blogs.view')->group(function () {
            Route::get('posts', 'BlogPostController@index')->name('posts.index');
            Route::get('posts/data', 'BlogPostController@data')->name('posts.data');
            Route::get('posts/create', 'BlogPostController@create')->name('posts.create')->middleware('permission:blogs.create');
            Route::post('posts', 'BlogPostController@store')->name('posts.store')->middleware('permission:blogs.create');
            Route::get('posts/{id}/edit', 'BlogPostController@edit')->name('posts.edit')->middleware('permission:blogs.update');
            Route::put('posts/{id}', 'BlogPostController@update')->name('posts.update')->middleware('permission:blogs.update');
            Route::delete('posts/{id}', 'BlogPostController@destroy')->name('posts.destroy')->middleware('permission:blogs.delete');
            Route::post('posts/{id}/toggle-status', 'BlogPostController@toggleStatus')->name('posts.toggleStatus')->middleware('permission:blogs.update');
        });
    });

    Route::group(['namespace' => 'Pharmacy', 'prefix' => 'pharmacy', 'middleware' => ['dashboard:pharmacy']], function () {


        Route::name('pharmacy.')->group(function () {

            Route::resource('pharmacy', 'ClinicController')->except('destroy', 'show', 'create', 'edit');

            Route::resource('medicine-departments', 'MedicineDepartmentController')
                ->except('create', 'edit', 'destroy', 'show');

            Route::get('search-medicine-departments', 'MedicineDepartmentController@search')
                ->name('medicine-departments.search');

            Route::get('delete-medicine-department-id/{medicine_department_id}', 'MedicineDepartmentController@delete')
                ->name('medicineDepartment.delete');

            Route::get('get-drugs-by-drug_id/{medicine_department_id}', 'DrugController@getDrugsByDrugId')
                ->name('medicineDepartment.getDrugsById');


            Route::resource('drugs', 'DrugController')->except('create', 'destroy', 'show');
            Route::get('delete-drug/{drug_id}', 'DrugController@delete')->name('drugs.delete');
            Route::get('get-alternatives-drugs/{drug_id}', 'DrugController@getAlternativesDrugs')->name('drugs.getAlternativesDrugs');
            Route::put('update-alternative-drug', 'DrugController@updateAlternativeDrug')->name('drugs.updateAlternativeDrug');
            Route::get('delete-alternative-drug/{drug_id}', 'DrugController@deleteAlternativeDrug')
                ->name('drugs.deleteAlternativeDrug');

            Route::get('get-balances-of-drug/{drug_id}', 'DrugController@getBalancesOfDrug')
                ->name('drugs.getBalancesOfDrug');
            Route::get('search-drug', 'DrugController@search')->name('drugs.search');

            // item unit
            Route::resource('item-units', 'ItemUnitController')->except('create', 'edit', 'destroy', 'show');
            Route::get('delete-unit/{item_unit_id}', 'ItemUnitController@delete')->name('itemUnits.delete');
            Route::get('search-unit', 'ItemUnitController@search')->name('units.search');


            Route::resource('customers', 'CustomerController')->except('create', 'destroy', 'show');
            Route::get('delete-customer/{customerId}', 'CustomerController@delete')->name('customers.delete');
            Route::get('search-customer', 'CustomerController@search')->name('customers.search');


            Route::resource('suppliers', 'SupplierController')->except('create', 'destroy', 'show');
            Route::get('delete-supplier/{supplierId}', 'SupplierController@delete')->name('suppliers.delete');
            Route::get('search-supplier', 'SupplierController@search')->name('suppliers.search');


            Route::resource('stores', 'StoreController')->except('create', 'destroy', 'show');
            Route::get('delete-store/{store_id}', 'StoreController@delete')->name('stores.delete');
            Route::get('search-store', 'StoreController@search')->name('stores.search');


            Route::resource('inventory-records', 'InventoryRecordController')->except('create', 'destroy', 'show');
            Route::get('delete-inventory-record/{inventory_record_id}', 'InventoryRecordController@delete')->name('inventoryRecord.delete');
            Route::get('search-inventory-record', 'InventoryRecordController@search')->name('inventory-records.search');


            Route::resource('inventory', 'InventoryController')->except('create', 'destroy', 'show');
            Route::get('delete-inventory/{inventory_id}', 'InventoryController@delete')->name('inventory.delete');
            Route::get('get-item-not-have-inventory', 'InventoryController@getItemsNotHaveInventor')->name('inventory.getItemsNotHaveInventor');
            Route::get('data-item-not-have-inventory', 'InventoryController@dataItemsNotHaveInventor')->name('inventory.dataItemsNotHaveInventor');

            Route::get('search-inventory', 'InventoryController@search')->name('inventory.search');

            Route::resource('receipts-payments', 'ReceiptPaymentBondController')->except('create', 'destroy', 'show');
            Route::get('search-receipts-payments', 'ReceiptPaymentBondController@search')->name('receipts-payments.search');

            Route::get('get-tax-by-id-in-drugs', 'PurchaseInvoiceController@getItemById')->name('getItemById');


            Route::resource('purchase-invoice', 'PurchaseInvoiceController')->except('destroy', 'show');
            Route::get('delete-purchase-invoice/{purchase_invoice_id}', 'PurchaseInvoiceController@delete')->name('PurchaseInvoice.delete');
            Route::get('search-purchase-invoice', 'PurchaseInvoiceController@search')->name('purchase-invoice.search');

            Route::resource('sale-invoice', 'SaleInvoiceController')->except('destroy', 'show');
            Route::get('delete-sale-invoice/{sale_invoice_id}', 'SaleInvoiceController@delete')->name('SaleInvoice.delete');
            Route::get('search-sale-invoice', 'SaleInvoiceController@search')->name('sale-invoice.search');

            Route::resource('patient-sale-invoice', 'PatientSaleInvoiceController')->except('destroy', 'show');
            Route::get('delete-patient-sale-invoice/{patient_sale_invoice_id}', 'PatientSaleInvoiceController@delete')->name('PatientSaleInvoice.delete');
            Route::get('search-patient-sale-invoice', 'PatientSaleInvoiceController@search')->name('patient-sale-invoice.search');
            Route::get('get-drugs-belongs-to-patient', 'PatientSaleInvoiceController@getDrugsBelongsToPatient')
                ->name('patient-sale-invoice.getDrugsBelongsToPatient');

            Route::get('get-drugs-existed-in-store}', 'SaleInvoiceController@getDrugsExistedInStore')
                ->name('sale-invoice.getDrugsExistedInStore');

            Route::group(['namespace' => 'Reports'], function () {
                Route::get('get-suppliers-and-clients-accounts-report', 'ReportController@getSuppliersAndClientsAccountsReport')
                    ->name('reports.getSuppliersAndClientsAccountsReport');

                Route::get('data-suppliers-and-clients-accounts-report', 'ReportController@dataSuppliersAndClientsAccountsReport')
                    ->name('reports.dataSuppliersAndClientsAccountsReport');

                Route::get('get-sales-report', 'ReportController@getSalesReport')
                    ->name('reports.getSalesReport');

                Route::get('data-sales-report', 'ReportController@dataSalesReport')
                    ->name('reports.dataSalesReport');

                Route::get('get-sales-invoice-report', 'ReportController@getSalesInvoiceReport')
                    ->name('reports.getSalesInvoiceReport');

                Route::get('data-sales-invoice-report', 'ReportController@dataSalesInvoiceReport')
                    ->name('reports.dataSalesInvoiceReport');


                Route::get('get-purchase-report', 'ReportController@getPurchaseReport')
                    ->name('reports.getPurchaseReport');

                Route::get('data-purchase-report', 'ReportController@dataPurchaseReport')
                    ->name('reports.dataPurchaseReport');

                Route::get('get-purchase-invoice-report', 'ReportController@getPurchaseInvoiceReport')
                    ->name('reports.getPurchaseInvoiceReport');

                Route::get('data-purchase-invoice-report', 'ReportController@dataPurchaseInvoiceReport')
                    ->name('reports.dataPurchaseInvoiceReport');

                Route::get('get-suppliers-report', 'ReportController@getSuppliersReport')
                    ->name('reports.getSuppliersReport');

                Route::get('data-suppliers-report', 'ReportController@dataSupplierReport')
                    ->name('reports.dataSupplierReport');


                Route::get('get-drugs-report', 'ReportController@getDrugsReport')
                    ->name('reports.getDrugsReport');

                Route::get('data-drugs-report', 'ReportController@dataDrugsReport')
                    ->name('reports.dataDrugsReport');

                Route::get('get-drugs-movement-report', 'ReportController@getDrugsMovementReport')
                    ->name('reports.getDrugsMovementReport');

                Route::get('data-drugs-movement-report', 'ReportController@dataDrugsMovementReport')
                    ->name('reports.dataDrugsMovementReport');


                Route::get('get-pharmacy-invoices-reports', 'ReportController@getPharmacyInvoiceReports')
                    ->name('reports.getPharmacyInvoiceReports');

                Route::get('data-pharmacy-invoices-reports', 'ReportController@dataPharmacyInvoiceReports')
                    ->name('reports.dataPharmacyInvoiceReports');

                Route::get('get-warnings-reports', 'ReportController@getWarningReports')
                    ->name('reports.getWarningReports');

                Route::get('data-warnings-reports', 'ReportController@dataWarningReports')
                    ->name('reports.dataWarningReports');

                Route::get('get-pharmacy-inventory-reports', 'ReportController@getPharmacyInventoryReports')
                    ->name('reports.getPharmacyInventoryReports');

                Route::get('data-pharmacy-inventory-reports', 'ReportController@dataPharmacyInventoryReports')
                    ->name('reports.dataPharmacyInventoryReports');
                Route::get('get-inventory-items-reports/{inventory_record_id}', 'ReportController@getInventoryItemsReports')
                    ->name('reports.getInventoryItemsReports');

            });

        });

    });

    Route::group(['namespace' => 'Reception', 'middleware' => ['dashboard:reception']], function () {

        Route::middleware('permission:patients.view')->group(function () {
            Route::get('add-patient', 'patientsController@add_patient')->name('add-patient')->middleware('permission:patients.create');
            Route::post('create-patient', 'patientsController@create_patient')->name('create-patient')->middleware('permission:patients.create');
            Route::get('getInsuranceClasses', 'patientsController@getInsuranceClasses')->name('getInsuranceClasses');
            Route::get('getCities', 'patientsController@getCities')->name('getCities');
            Route::get('getRegions', 'patientsController@getRegions')->name('getRegions');
            Route::get('patients', 'patientsController@patients')->name('patients');
            Route::get('edit-patient/{id}', 'patientsController@edit_patient')->name('edit-patient')->middleware('permission:patients.update');
            Route::get('services/{id}', 'patientsController@services')->name('services');
            Route::post('confirm-service/{id}', 'patientsController@confirm_service')->name('confirm-service');
            Route::post('transfer-service/{id}', 'patientsController@transfer_service')->name('transfer-service');
            Route::get('patients/search', 'patientsController@search')->name('patients.search');
            Route::get('attachments/{patient_id?}', 'AttachmentsController@attachments')->name('attachments');
            Route::post('add-attachment', 'AttachmentsController@add_attachment')->name('add-attachment');
            Route::delete('destroy-attachment/{id}', 'AttachmentsController@destroy_attachment')->name('destroy-attachment');
        });

        Route::middleware('permission:appointments.view')->group(function () {
            Route::get('appointments/{patient_id?}', 'AppointmentsController@appointments')->name('appointments');
            Route::get('add-appointment', 'AppointmentsController@add_appointment')->name('add-appointment')->middleware('permission:appointments.create');
            Route::get('getDoctorsFromSpecialists', 'AppointmentsController@getDoctorsFromSpecialists')->name('getDoctorsFromSpecialists');
            Route::get('getQrCodeUser', 'AppointmentsController@getQrCodeUser')->name('getQrCodeUser');
            Route::post('create-appointment', 'AppointmentsController@create_appointment')->name('create-appointment')->middleware('permission:appointments.create');
            Route::delete('cancelReservation/{id}', 'AppointmentsController@cancel_reservation')->name('cancelReservation')->middleware('permission:appointments.cancel');
            Route::delete('WaitingListReservation/{id}', 'AppointmentsController@waitingList_reservation')->name('WaitingListReservation');
            Route::put('completeReservation/{id}', 'AppointmentsController@completeReservation')->name('complete.reservation')->middleware('permission:appointments.complete');
        });

        Route::get('doctors-requests', 'DoctorsRequestsController@index')->name('doctors-requests');
        Route::get('/doctors-requests/filter', 'DoctorsRequestsController@doctor_request_filter')->name('doctors-requests.filter');
        Route::delete('confirmService/{id}/{type}', 'DoctorsRequestsController@confirm_service')->name('confirmService');

        Route::middleware('permission:invoices.view')->group(function () {
            Route::get('invoices/{patient_id?}', 'InvoicesController@invoices')->name('invoices');
            Route::get('invoice-view/{invoice_id}', 'InvoicesController@invoice_view')->name('invoice-view');
            Route::get('create-invoice', 'InvoicesController@create_invoice')->name('create-invoice')->middleware('permission:invoices.create');
            Route::get('create-invoice-reservation/{reservation_id}', 'InvoicesController@create_invoice_reservation')->name('create-invoice-reservation')->middleware('permission:invoices.create');
            Route::post('add-invoice', 'InvoicesController@add_invoice')->name('add-invoice')->middleware('permission:invoices.create');
            Route::get('getServices', 'InvoicesController@getServices')->name('getServices');
            Route::get('getServicesName', 'InvoicesController@getServicesName')->name('getServicesName');
            Route::get('bonds/{patient_id?}', 'BondsController@bonds')->name('bonds');
            Route::post('create-bond', 'BondsController@create_bond')->name('create-bond');
        });

    });


    Route::middleware('permission:doctors_ratings.view')->group(function () {
        Route::get('doctors-ratings', 'DoctorRatingController@index')->name('admin.doctors.ratings');
    });


    Route::get('dashboard', 'DashboardController@Dashboard')->name('admin.dashboard');
    Route::get('logout', 'LoginController@logout')->name('admin.logout');

    // Shared chat (reception + doctor)
    Route::middleware('permission:chat.view')->namespace('Doctors')->group(function () {
        Route::get('/load-chat', 'ChatController@loadChatMessages')->name('load-chat');
        Route::post('sendMessage', 'ChatController@sendMessage')->name('sendMessage');
        Route::get('/booking/{id}/chat', 'ChatController@bookingChat')->name('booking.chat');
        Route::get('mark-as-read', 'ChatController@markAsRead')->name('markAsRead');
        Route::get('chatList', 'ChatController@chatList')->name('chatList');
        Route::get('/appointments/chat/{reservation_id}', 'ChatController@appointments_chat')->name('appointments.chat');
    });

    Route::middleware('permission:departments.view')->group(function () {
        Route::get('departments', 'DepartmentsController@index')->name('departments');
        Route::post('add-department', 'DepartmentsController@add_department')->name('add-department')->middleware('permission:departments.create|departments.update|departments.delete');
        Route::post('edit-department/{id}', 'DepartmentsController@edit_department')->name('edit-department')->middleware('permission:departments.create|departments.update|departments.delete');
        Route::get('update-status-department/{id}/{status}', 'DepartmentsController@update_status_department')->name('update-status-department')->middleware('permission:departments.create|departments.update|departments.delete');
        Route::delete('destroy-department/{id}', 'DepartmentsController@destroy_department')->name('destroy-department')->middleware('permission:departments.create|departments.update|departments.delete');
    });


    Route::middleware('permission:offers.view')->group(function () {
        Route::get('offers', 'OffersController@index')->name('offers');
        Route::post('add-offer', 'OffersController@add_offer')->name('add-offer')->middleware('permission:offers.create');
        Route::post('edit-offer/{id}', 'OffersController@edit_offer')->name('edit-offer')->middleware('permission:offers.update');
        Route::get('update-status-offer/{id}/{status}', 'OffersController@update_status_offer')->name('update-status-offer')->middleware('permission:offers.update');
        Route::delete('destroy-offer/{id}', 'OffersController@destroy_offer')->name('destroy-offer')->middleware('permission:offers.delete');
    });
    Route::middleware('permission:offer_requests.view')->group(function () {
        Route::get('offer-requests', 'OfferRequestsController@index')->name('offer-requests');
    });

    //create posts
    Route::get('posts', 'PostsController@index')->name('posts');
    Route::post('add-post', 'PostsController@add_post')->name('add-post');
    Route::post('edit-post/{id}', 'PostsController@edit_post')->name('edit-post');
    Route::get('update-status-post/{id}/{status}', 'PostsController@update_status_post')->name('update-status-post');
    Route::delete('destroy-post/{id}', 'PostsController@destroy_post')->name('destroy-post');


    // create department shifts
    Route::get('department-shifts/{department_id}', 'DepartmentShiftsController@index')->name('department-shifts');
    Route::post('add-department-shift/{department_id}', 'DepartmentShiftsController@add_department_shift')->name('add-department-shift');
    Route::post('edit-department-shift/{id}', 'DepartmentShiftsController@edit_department_shift')->name('edit-department-shift');
    Route::get('update-status-department-shift/{id}/{status}', 'DepartmentShiftsController@update_status_department_shift')->name('update-status-department-shift');
    Route::delete('destroy-department-shift/{id}', 'DepartmentShiftsController@destroy_department_shift')->name('destroy-department-shift');


    //Add employee inside department
    Route::get('create-department-employee/{department_id}', 'DepartmentEmployeesController@create_department_employee')->name('create-department-employee');
    Route::get('department-employees/{department_id}', 'DepartmentEmployeesController@index')->name('department-employees');
    Route::get('AddSuper', 'DepartmentEmployeesController@AddSuper')->name('admin.AddSuper');
    Route::post('add-department-employee/{department_id}', 'DepartmentEmployeesController@add_department_employee')->name('add-department-employee');
    Route::get('UpdateStatusDepartmentEmployees/{id}/{status}', 'DepartmentEmployeesController@UpdateStatusDepartmentEmployees')->name('UpdateStatusDepartmentEmployees');
    Route::get('department-employee-update/{id}', 'DepartmentEmployeesController@department_employee_update')->name('department-employee-update');
    Route::post('update-department-employee/{id}', 'DepartmentEmployeesController@update_department_employee')->name('update-department-employee');
    Route::delete('destroyDepartmentEmployee/{id}', 'DepartmentEmployeesController@destroyDepartmentEmployee')->name('destroyDepartmentEmployee');


    // create department shifts
    Route::get('employee-shifts/{employee_id}', 'EmployeeShiftsController@index')->name('employee-shifts');
    Route::post('add-employee-shift/{employee_id}', 'EmployeeShiftsController@add_employee_shift')->name('add-employee-shift');
    Route::post('edit-employee-shift/{id}', 'EmployeeShiftsController@edit_employee_shift')->name('edit-employee-shift');
    Route::get('update-status-employee-shift/{id}/{status}', 'EmployeeShiftsController@update_status_employee_shift')->name('update-status-employee-shift');
    Route::delete('destroy-employee-shift/{id}', 'EmployeeShiftsController@destroy_employee_shift')->name('destroy-employee-shift');


    Route::get('/employee/{employee}/calendar', 'EmployeeShiftsController@calendar')->name('employee.calendar');
    Route::post('/employee/shift/{shift}/move', 'EmployeeShiftsController@move')->name('employee.shift.move');


    Route::middleware('permission:clinic_specialties.view')->group(function () {
        Route::get('specialties', 'SpecialtiesController@index')->name('specialties');
        Route::post('add-specialty', 'SpecialtiesController@add_specialty')->name('add-specialty')->middleware('permission:clinic_specialties.create|clinic_specialties.update|clinic_specialties.delete');
        Route::post('update-specialty/{id}', 'SpecialtiesController@update_specialty')->name('update-specialty')->middleware('permission:clinic_specialties.create|clinic_specialties.update|clinic_specialties.delete');
        Route::get('update-status-specialty/{id}/{status}', 'SpecialtiesController@update_status_specialty')->name('update-status-specialty')->middleware('permission:clinic_specialties.create|clinic_specialties.update|clinic_specialties.delete');
        Route::delete('destroy-specialty/{id}', 'SpecialtiesController@destroy_specialty')->name('destroy-specialty')->middleware('permission:clinic_specialties.create|clinic_specialties.update|clinic_specialties.delete');
        Route::post('update-bulk-specialties', 'SpecialtiesController@updateBulkSpecialties')->name('update-bulk-specialties')->middleware('permission:clinic_specialties.create|clinic_specialties.update|clinic_specialties.delete');
    });


    Route::middleware('permission:branches.view')->group(function () {
        Route::get('branches', 'BranchesController@index')->name('branches');
        Route::post('add-branch', 'BranchesController@add_branch')->name('add-branch')->middleware('permission:branches.create|branches.update|branches.delete');
        Route::post('edit-branch/{id}', 'BranchesController@edit_branch')->name('edit-branch')->middleware('permission:branches.create|branches.update|branches.delete');
        Route::get('update-status-branch/{id}/{status}', 'BranchesController@update_status_branch')->name('update-status-branch')->middleware('permission:branches.create|branches.update|branches.delete');
        Route::delete('destroy-branch/{id}', 'BranchesController@destroy_branch')->name('destroy-branch')->middleware('permission:branches.create|branches.update|branches.delete');
    });


    // change password
    Route::get('change-password', 'ProfileController@change_password')->name('change-password');
    Route::post('add-password', 'ProfileController@add_password')->name('add-password');

    // points clinic
    Route::get('points', 'PointsController@index')->name('points');

    Route::middleware('permission:loyalty_program.view')->prefix('loyalty')->group(function () {
        Route::get('/', 'LoyaltyDashboardController@index')->name('loyalty.dashboard');
        Route::get('coupons', 'LoyaltyDashboardController@coupons')->name('loyalty.coupons');
        Route::post('coupons', 'LoyaltyDashboardController@storeCoupon')->name('loyalty.coupons.store')->middleware('permission:loyalty_program.create|loyalty_program.update|loyalty_program.delete');
        Route::put('coupons/{id}', 'LoyaltyDashboardController@updateCoupon')->name('loyalty.coupons.update')->middleware('permission:loyalty_program.create|loyalty_program.update|loyalty_program.delete');
        Route::get('coupons/{id}/status/{status}', 'LoyaltyDashboardController@updateCouponStatus')->name('loyalty.coupons.status')->middleware('permission:loyalty_program.create|loyalty_program.update|loyalty_program.delete');
        Route::delete('coupons/{id}', 'LoyaltyDashboardController@destroyCoupon')->name('loyalty.coupons.destroy')->middleware('permission:loyalty_program.create|loyalty_program.update|loyalty_program.delete');
        Route::get('redemptions', 'LoyaltyDashboardController@redemptions')->name('loyalty.redemptions');
        Route::get('redemptions/{id}/send-otp', 'LoyaltyDashboardController@sendRedemptionOtp')->name('loyalty.redemptions.send-otp')->middleware('permission:loyalty_program.create|loyalty_program.update|loyalty_program.delete');
        Route::post('redemptions/{id}/confirm', 'LoyaltyDashboardController@confirmRedemption')->name('loyalty.redemptions.confirm')->middleware('permission:loyalty_program.create|loyalty_program.update|loyalty_program.delete');
        Route::get('transactions', 'LoyaltyDashboardController@transactions')->name('loyalty.transactions');
    });
    // attendance and departure
    Route::get('attendance-departure', 'AttendanceAndDepartureController@attendance_departure')->name('attendance-departure');
    Route::get('view-employee/{employee_id}', 'AttendanceAndDepartureController@view_employee')->name('view-employee');
    Route::get('employee-permissions/{employee_id}', 'AttendanceAndDepartureController@employee_permissions')->name('employee-permissions');
    Route::get('update-status-permission/{id}/{status}', 'AttendanceAndDepartureController@update_status_permission')->name('update-status-permission');

    // ContactUs requests
    Route::get('attendance-setting', 'AttendanceAndDepartureController@attendance_setting')->name('attendance-setting');
    Route::post('add-attendance-setting/{id}', 'AttendanceAndDepartureController@add_attendance_setting')->name('add-attendance-setting');

    // get sub specialist
    Route::get('getSubSpecialist', 'DepartmentEmployeesController@getSubSpecialist')->name('getSubSpecialist');
    // search about patient file
    Route::get('search-patient-file', 'SearchController@search_patient_file')->name('search-patient-file');

    // Doctor time slots: used by the doctor (follow-up booking) and reception (add appointment) dashboards.
    Route::get('/get-available-times', 'Doctors\MedicineController@getAvailableTimes')
        ->name('get.available.times')
        ->middleware('dashboard:doctor,reception');

    Route::group(['namespace' => 'Doctors', 'middleware' => ['dashboard:doctor']], function () {


        // edit profile
        Route::get('edit-profile', 'ProfileController@index')->name('edit-profile');
        Route::get('request-permission', 'PermissionsController@index')->name('request-permission');
        Route::post('send-request-permission', 'PermissionsController@send_request_permission')->name('send-request-permission');


        //create drug
        Route::get('drugs', 'DrugsController@index')->name('drugs');
        Route::get('create-drug', 'DrugsController@create_drug')->name('create-drug');
        Route::post('add-drug', 'DrugsController@add_drug')->name('add-drug');
        Route::get('update-drug/{id}', 'DrugsController@update_drug')->name('update-drug');
        Route::post('edit-drug/{id}', 'DrugsController@edit_drug')->name('edit-drug');
        Route::get('update-status-drug/{id}/{status}', 'DrugsController@update_status_drug')->name('update-status-drug');
        Route::delete('destroy-drug/{id}', 'DrugsController@destroy_drug')->name('destroy-drug');


        // create drug sections
        Route::get('drug-sections/{department_id}', 'DrugSectionsController@index')->name('drug-sections');
        Route::get('create-drug-section/{department_id}', 'DrugSectionsController@create_drug_section')->name('create-drug-section');
        Route::post('add-drug-section/{department_id}', 'DrugSectionsController@add_drug_section')->name('add-drug-section');
        Route::get('update-drug-section/{id}', 'DrugSectionsController@update_drug_section')->name('update-drug-section');
        Route::post('edit-drug-section/{id}', 'DrugSectionsController@edit_drug_section')->name('edit-drug-section');
        Route::get('update-status-drug-section/{id}/{status}', 'DrugSectionsController@update_status_drug_section')->name('update-status-drug-section');
        Route::delete('destroy-drug-section/{id}', 'DrugSectionsController@destroy_drug_section')->name('destroy-drug-section');
        // patients waiting
        Route::get('patients-waiting', 'PatientsWaitingController@index')->name('patients-waiting');
        Route::get('patient-file/{reservation_id?}', 'PatientsWaitingController@patient_file')->name('patient-file');
        Route::get('medical-prescription/{reservation_id?}', 'PatientsWaitingController@medical_prescription')->name('medical-prescription');


        Route::get('patient-services/{user_id}/{type}', 'PatientsWaitingController@patient_services')->name('patient-services');
        Route::get('getDoctorsFromSpecialist', 'PatientsWaitingController@getDoctorsFromSpecialist')->name('getDoctorsFromSpecialist');

        Route::post('add-status-conversion/{user_id}', 'PatientsWaitingController@add_status_conversion')->name('add-status-conversion');
        Route::delete('reservation-finished/{reservation_id}', 'PatientsWaitingController@reservation_finished')->name('reservation-finished');
        Route::post('replace-reservation/{reservation_id}', 'PatientsWaitingController@replace_reservation')->name('replace-reservation');

        // doctor   patient service file
        Route::get('patient-service-file/{user_id}/{type}', 'PatientFileController@patient_service_file')->name('patient-service-file');
        Route::post('create-patient-service-file/{reservation_id}', 'PatientFileController@create_patient_service_file')->name('create-patient-service-file');
        Route::delete('destroyPatientService/{id}', 'PatientFileController@destroyPatientService')->name('destroyPatientService');

        // patient invoices
        Route::get('patient-invoices/{user_id}', 'PatientFileController@patient_invoices')->name('patient-invoices');
        Route::get('patient-sick-leave/{reservation_id}', 'PatientFileController@patient_sick_leave')->name('patient-sick-leave');
        Route::get('companion-sick-leave/{user_id}', 'PatientFileController@companion_sick_leave')->name('companion-sick-leave');

        // create-sick-leave
        Route::post('create-sick-leave/{reservation_id}', 'PatientFileController@create_sick_leave')->name('create-sick-leave');

        // followup patient
        Route::post('followup_patient/{reservation_id}', 'PatientFileController@followup_patient')->name('followup_patient');
        // add vital_signs
        Route::post('create-vital-signs/{reservation_id}', 'MedicineController@create_vital_signs')->name('create-vital-signs');

        Route::post('create_schedule_consultation/{reservation_id}', 'MedicineController@create_schedule_consultation')->name('create_schedule_consultation');


        // visit page reservation
        Route::get('/visit-page-reservation/{reservation_id}', 'VisitPageReservationController@visit_page_reservation')->name('visit-page-reservation');

        // delete reservation
        Route::delete('destroyReservation/{id}', 'MedicineController@destroyReservation')->name('destroyReservation');


        // add medicine
        Route::get('patients-waiting', 'PatientsWaitingController@index')->name('patients-waiting');

        // previous-revelations
        Route::get('previous-revelations/{reservation_id}', 'PatientsWaitingController@previous_revelations')->name('previous-revelations');

        // add medicine
        Route::get('add-medicine/{reservation_id}', 'MedicineController@add_medicine')->name('add-medicine');
        // new reservation
        Route::get('new-reservation/{reservation_id}', 'MedicineController@new_reservation')->name('new-reservation');
        Route::post('create-medicine/{reservation_id}', 'MedicineController@create_medicine')->name('create-medicine');

        // reservation
        Route::post('reservation-notes/{reservation_id}', 'MedicineController@reservation_notes')->name('reservation-notes');

        // attendance and departure
        Route::get('doctor-attendance-departure', 'AttendanceAndDepartureController@attendance_departure')->name('doctor-attendance-departure');
        Route::get('employee-clinic-permissions/{employee_id}', 'AttendanceAndDepartureController@employee_permissions')->name('employee-clinic-permissions');

        Route::get('employee-clinic-shifts', 'AttendanceAndDepartureController@employee_shifts')->name('employee-clinic-shifts');

        // medical reports
        Route::get('doctor-medical-reports', 'MedicalReportsController@medical_reports')->name('doctor-medical-reports');
        Route::get('patient-report/{id}/{type?}', 'MedicalReportsController@patient_report')->name('patient-report');

        // prescription record
        Route::get('prescription-record', 'PrescriptionRecordController@prescription_record')->name('prescription-record');

        // doctor appointment
        Route::get('doctor-appointment', 'AppointmentsController@doctor_appointment')->name('doctor-appointment');
        Route::post('add-doctor-condition', 'AppointmentsController@add_doctor_condition')->name('add-doctor-condition');

        // patient appointment
        Route::get('patient-appointment', 'AppointmentsController@patient_appointment')->name('patient-appointment');
        Route::delete('cancel-reservation/{id}', 'AppointmentsController@cancel_reservation')->name('cancel-reservation');
        Route::post('send-contact-reservation/{id}', 'AppointmentsController@send_contact_reservation')->name('send-contact-reservation');

        // chat
        Route::get('chat', 'ChatController@index')->name('chat');
        Route::get('create-chat', 'ChatController@create_chat')->name('create-chat');
        Route::post('add-chat', 'ChatController@add_chat')->name('add-chat');

    });

    Route::group(['namespace' => 'Pharmacy', 'middleware' => ['dashboard:pharmacy']], function () {
        // new prescription
        Route::get('new-prescription', 'NewPrescriptionController@new_prescription')->name('new-prescription');
        Route::get('diagnosis-display/{id}', 'NewPrescriptionController@diagnosis_display')->name('diagnosis-display');
        Route::post('add-drug-pharmacy/{reservation_id}', 'NewPrescriptionController@add_drug_pharmacy')->name('add-drug-pharmacy');
    });

    Route::group(['namespace' => 'Lab', 'middleware' => ['dashboard:lab']], function () {
        //create service category
        Route::get('services-categories', 'ServicesCategoriesController@index')->name('services-categories');
        Route::get('create-services-category', 'ServicesCategoriesController@create_services_category')->name('create-services-category');
        Route::post('add-services-category', 'ServicesCategoriesController@add_services_category')->name('add-services-category');
        Route::get('update-services-category/{id}', 'ServicesCategoriesController@update_services_category')->name('update-services-category');
        Route::post('edit-services-category/{id}', 'ServicesCategoriesController@edit_services_category')->name('edit-services-category');
        Route::get('update-status-services-category/{id}/{status}', 'ServicesCategoriesController@update_status_services_category')->name('update-status-services-category');
        Route::delete('destroy-services-category/{id}', 'ServicesCategoriesController@destroy_services_category')->name('destroy-services-category');


        // create drug sections

        Route::get('category-analysis/{department_id}', 'CategoryAnalysisController@index')->name('category-analysis');
        Route::get('create-category-analysis/{department_id}', 'CategoryAnalysisController@create_category_analysis')->name('create-category-analysis');
        Route::post('add-category-analysis/{department_id}', 'CategoryAnalysisController@add_category_analysis')->name('add-category-analysis');
        Route::get('update-category-analysis/{id}', 'CategoryAnalysisController@update_category_analysis')->name('update-category-analysis');
        Route::post('edit-category-analysis/{id}', 'CategoryAnalysisController@edit_category_analysis')->name('edit-category-analysis');
        Route::get('update-status-category-analysis/{id}/{status}', 'CategoryAnalysisController@update_status_category_analysis')->name('update-status-category-analysis');
        Route::delete('destroy-category-analysis/{id}', 'CategoryAnalysisController@destroy_category_analysis')->name('destroy-category-analysis');


        // analysis attribute
        Route::get('analysis-attributes/{service_id}', 'AnalysisAttributesController@index')->name('analysis-attributes');

        Route::post('create-analysis-attributes/{service_id}', 'AnalysisAttributesController@create_analysis_attributes')->name('create-analysis-attributes');
//        Route::get('update-category-analysis/{id}', 'CategoryAnalysisController@update_category_analysis')->name('update-category-analysis');
//        Route::post('edit-category-analysis/{id}', 'CategoryAnalysisController@edit_category_analysis')->name('edit-category-analysis');
//        Route::get('update-status-category-analysis/{id}/{status}', 'CategoryAnalysisController@update_status_category_analysis')->name('update-status-category-analysis');
//        Route::delete('destroy-category-analysis/{id}', 'CategoryAnalysisController@destroy_category_analysis')->name('destroy-category-analysis');


        Route::get('patient-analysis/{patient_id}', 'AnalysisController@patient_analysis')->name('patient-analysis');
        Route::post('confirm-receipt/{id}', 'AnalysisController@confirm_receipt')->name('confirm-receipt');
        Route::get('upload-result/{test_result_id}', 'AnalysisController@upload_result')->name('upload-result');
        Route::post('send-result-analysis/{id}', 'AnalysisController@send_result_analysis')->name('send-result-analysis');
        // re analysis
        Route::post('Re-analysis/{id}', 'AnalysisController@re_analysis')->name('Re-analysis');

    });
    // aboutUs Settings
    Route::middleware('permission:settings.view|settings.update')->group(function () {
        Route::get('setting/{type}', 'AboutUsController@index')->name('setting');
        Route::get('app-setting/{setting_type}/{app_type}', 'AboutUsController@app_setting')->name('app-setting');
        Route::post('update-setting/{id}', 'AboutUsController@update_setting')->name('update-setting')->middleware('permission:settings.update');
    });


    // ContactUs / complaints (clinic) + patient messages (reception)
    Route::middleware('permission:complaints.view')->group(function () {
        Route::get('contactUs', 'ContactUsController@index')->name('contactUs');
    });
    Route::middleware('permission:patient_messages.view')->group(function () {
        Route::get('patient-messages', 'ContactUsController@patientMessages')->name('reception.patient-messages');
    });
    Route::middleware('permission:complaints.view|patient_messages.view')->group(function () {
        Route::get('reply/{id}', 'ContactUsController@reply')->name('reply')->middleware('permission:complaints.update|patient_messages.update');
        Route::post('add-reply/{id}', 'ContactUsController@add_reply')->name('add-reply')->middleware('permission:complaints.update|patient_messages.update');
        Route::delete('delete-message/{id}', 'ContactUsController@delete_message')->name('delete-message')->middleware('permission:complaints.delete|patient_messages.delete');
    });


    // team social media
    Route::get('SocialMedia', 'AttendanceAndDepartureController@social_media')->name('SocialMedia');
    Route::get('update-status-socialMedia/{id}/{status}', 'AttendanceAndDepartureController@update_status_socialMedia');
    Route::post('edit-SocialMedia/{id}/{admin_id}', 'AttendanceAndDepartureController@edit_SocialMedia')->name('edit-SocialMedia');


    //Add Supervisor and make permission each supervisor
    Route::get('create-supervisor', 'SuperVisorController@create_supervisor')->name('create-supervisor');
    Route::get('supervisor', 'SuperVisorController@index')->name('supervisor');
    Route::get('AddSuper', 'SuperVisorController@AddSuper')->name('admin.AddSuper');
    Route::post('AddSupervisor', 'SuperVisorController@AddSupervisor')->name('AddSupervisor');
    Route::get('UpdateStatusSuper/{id}/{status}', 'SuperVisorController@UpdateStatusSuper')->name('UpdateStatusSuper');
    Route::get('supervisor-update/{id}', 'SuperVisorController@supervisor_update')->name('supervisor-update');
    Route::post('EditAccountSupervisor/{id}', 'SuperVisorController@EditAccountSupervisor')->name('EditAccountSupervisor');
    Route::delete('destroyAccount/{id}', 'SuperVisorController@destroyAccount')->name('destroyAccount');

    //Clinic supervisor + staff/roles
    Route::group(['namespace' => 'Clinic', 'prefix' => 'clinic', 'middleware' => ['dashboard:clinic']], function () {
        Route::middleware('permission:supervisors.view')->group(function () {
            Route::get('supervisor', 'SuperVisorController@index')->name('clinic.supervisor');
            Route::get('create-supervisor', 'SuperVisorController@create_supervisor')->name('clinic.supervisor.create')->middleware('permission:supervisors.create');
            Route::post('AddSupervisor', 'SuperVisorController@AddSupervisor')->name('clinic.supervisor.store')->middleware('permission:supervisors.create');
            Route::get('supervisor-edit/{id}', 'SuperVisorController@supervisor_update')->name('clinic.supervisor.edit')->middleware('permission:supervisors.update');
            Route::post('supervisor-update/{id}', 'SuperVisorController@EditAccountSupervisor')->name('clinic.supervisor.update')->middleware('permission:supervisors.update');
            Route::get('update-status-supervisor/{id}/{status}', 'SuperVisorController@UpdateStatusSuper')->name('clinic.supervisor.status')->middleware('permission:supervisors.update');
            Route::delete('destroyAccount/{id}', 'SuperVisorController@destroyAccount')->name('clinic.supervisor.destroy')->middleware('permission:supervisors.delete');
        });

        Route::middleware('permission:staff.view')->group(function () {
            Route::get('staff', 'StaffController@index')->name('clinic.staff.index');
            Route::get('staff/create', 'StaffController@create')->name('clinic.staff.create')->middleware('permission:staff.create');
            Route::post('staff', 'StaffController@store')->name('clinic.staff.store')->middleware('permission:staff.create');
            Route::get('staff/{id}/edit', 'StaffController@edit')->name('clinic.staff.edit')->middleware('permission:staff.update');
            Route::put('staff/{id}', 'StaffController@update')->name('clinic.staff.update')->middleware('permission:staff.update');
            Route::delete('staff/{id}', 'StaffController@destroy')->name('clinic.staff.destroy')->middleware('permission:staff.delete');
        });

        Route::middleware('permission:roles.view')->group(function () {
            Route::get('roles', 'RolesController@index')->name('clinic.roles.index');
            Route::get('roles/{id}', 'RolesController@show')->name('clinic.roles.show');
        });
        Route::middleware('permission:roles.manage')->group(function () {
            Route::post('roles', 'RolesController@store')->name('clinic.roles.store');
            Route::put('roles/{id}', 'RolesController@update')->name('clinic.roles.update');
            Route::delete('roles/{id}', 'RolesController@destroy')->name('clinic.roles.destroy');
            Route::put('roles/{id}/permissions', 'RolesController@updatePermissions')->name('clinic.roles.permissions.update');
        });

        Route::middleware('permission:activity_logs.view')->group(function () {
            Route::get('activity-logs', 'ActivityLogController@index')->name('clinic.activity-logs.index');
            Route::get('activity-logs/{id}', 'ActivityLogController@show')->name('clinic.activity-logs.show');
        });
    });


    //profile admin
    Route::get('profile', 'ProfileController@index')->name('profile');

    Route::post('edit-profile/{id}', 'ProfileController@edit_profile')->name('edit-profile');

    Route::middleware('permission:financial_reports.view')->group(function () {
        Route::get('financial-reports', 'FinancialReportsController@index')->name('financial-reports.index');
    });

    Route::group(['namespace' => 'Clinic'], function () {
        // Each clinic/reception "Deals" sidebar link has its own permission.
        Route::middleware('permission:clinic_deals.view')->group(function () {
            Route::get('clinic-deals', 'ClinicDealsController@index')->name('clinic-deals.index');
            Route::get('clinic-deals/{id}', 'ClinicDealsController@show')->name('clinic-deals.show');
        });

        Route::get('clinic-deals-financial', 'ClinicDealsFinancialController@index')->name('clinic-deals-financial.index')->middleware('permission:clinic_deals_financial.view');

        Route::middleware('permission:manage_deals.view')->group(function () {
            Route::get('manage-deals', 'ManageDealsController@index')->name('manage-deals.index');
            Route::get('manage-deals/assign', 'ManageDealsController@assignForm')->name('manage-deals.assign')->middleware('permission:manage_deals.assign');
            Route::post('manage-deals/assign', 'ManageDealsController@assign')->name('manage-deals.assign.store')->middleware('permission:manage_deals.assign');
            Route::get('manage-deals/patients', 'ManageDealsController@searchPatients')->name('manage-deals.patients')->middleware('permission:manage_deals.assign');
            Route::get('manage-deals/{id}', 'ManageDealsController@show')->name('manage-deals.show');
            Route::post('manage-deals/{id}/confirm', 'ManageDealsController@confirm')->name('manage-deals.confirm')->middleware('permission:manage_deals.confirm');
        });
    });

    // Each clinic report has its own permission; export checks the section's permission in the controller.
    Route::prefix('clinic-reports')->name('clinic-reports.')->group(function () {
        Route::get('appointments', 'ClinicReportsController@appointments')->name('appointments')->middleware('permission:report_appointments.view');
        Route::get('doctors', 'ClinicReportsController@doctors')->name('doctors')->middleware('permission:report_doctors.view');
        Route::get('patients', 'ClinicReportsController@patients')->name('patients')->middleware('permission:report_patients.view');
        Route::get('reviews', 'ClinicReportsController@reviews')->name('reviews')->middleware('permission:report_reviews.view');
        Route::get('export/{section}', 'ClinicReportsController@export')->name('export')
            ->middleware('permission:report_appointments.view|report_doctors.view|report_patients.view|report_reviews.view');
    });

    Route::prefix('analytics')->name('analytics.')->group(function () {
        Route::get('/', 'AnalyticsReportsController@index')->name('index');
        Route::get('reservations', 'AnalyticsReportsController@reservations')->name('reservations');
        Route::get('by-status', 'AnalyticsReportsController@byStatus')->name('by-status');
        Route::get('time-based', 'AnalyticsReportsController@timeBased')->name('time-based');
        Route::get('by-doctor', 'AnalyticsReportsController@byDoctor')->name('by-doctor');
        Route::get('by-specialty', 'AnalyticsReportsController@bySpecialty')->name('by-specialty');
        Route::get('doctors', 'AnalyticsReportsController@doctors')->name('doctors');
        Route::get('patients', 'AnalyticsReportsController@patients')->name('patients');
        Route::get('ratings', 'AnalyticsReportsController@ratings')->name('ratings');
        Route::get('export/{section}', 'AnalyticsReportsController@export')->name('export');
        Route::post('ratings/{id}/resolve', 'AnalyticsReportsController@resolveReview')->name('ratings.resolve');
    });

    Route::get('reports', 'ReportController@index')->name('reports');
    Route::post('report-result', 'ReportController@report_result')->name('report-result');

    // notifications
    // Clinic/reception can only see and delete their notifications; sending is a platform feature.
    Route::middleware('permission:notifications.view')->group(function () {
        Route::get('notifications', 'NotificationController@index')->name('notifications');
        Route::delete('delete-notification/{id}', 'NotificationController@delete_notification')->name('delete-notification')->middleware('permission:notifications.delete');
    });

    // terms and condition
    Route::get('terms', 'TermsController@index')->name('terms');
    Route::get('update-status-terms/{id}/{status}', 'TermsController@update_status_terms');
    Route::post('add-terms', 'TermsController@create_terms')->name('add-terms');

    Route::post('edit-terms/{id}', 'TermsController@edit_terms')->name('edit-terms');
    Route::delete('delete-terms/{id}', 'TermsController@delete_terms')->name('delete-terms');


    Route::group(['namespace' => 'Nursing', 'middleware' => ['dashboard:nursing']], function () {
        //nursing-staff
        Route::get('nursing-staff', 'NursingStaffController@index')->name('nursing-staff.index');
        Route::post('nursing-staff', 'NursingStaffController@store')->name('nursing-staff.store');
        Route::get('/nursing-staff/edit/{id}', 'NursingStaffController@edit')->name('nursing-staff.edit');
        Route::put('/nursing-staff/update/{id}', 'NursingStaffController@update')->name('nursing-staff.update');
        Route::get('/nursing-staff/search', 'NursingStaffController@search')->name('nursing-staff.search');
        Route::get('/nursing-staff/filter', 'NursingStaffController@filter')->name('nursing-staff.filter');
        Route::get('/nursing-services/{id}/nursingServices', 'NursingStaffController@nursingServices')->name('nursing-services.nursingServices');
        Route::get('/nursing-services/{id}/nursingServicesfilter', 'NursingStaffController@nursingServicesfilter')->name('nursing-services.nursingServicesfilter');
        Route::delete('nursing-staff/{id}', 'NursingStaffController@destroy')->name('nursing-staff.delete');

        //nursing-request
        Route::get('nursing-requests', 'NursingRequestController@index')->name('nursing-requests.index');
        Route::get('nursing-requests/details/{id}', 'NursingRequestController@details')->name('nursing-requests.details');
        Route::get('/nursing-requests/confirmedService', 'NursingRequestController@confirmedService')->name('nursing-requests.confirmedService');
        Route::get('/nursing-requests/vital-signs/{id}', 'NursingRequestController@vitalSigns')->name('nursing-requests.vitalSigns');
        Route::put('/nursing-requests/vital-signs-update/{id}', 'NursingRequestController@vitalSignsUpdate')->name('vital-signs-update.vitalSignsUpdate');
        Route::get('/nursing-requests/search', 'NursingRequestController@search')->name('nursing-requests.search');
        Route::get('/nursing-requests/filter', 'NursingRequestController@filter')->name('nursing-requests.filter');


        //emergency
        Route::get('create-emergency', 'EmergencyController@create')->name('create-emergency.create');
        Route::post('store-emergency', 'EmergencyController@store')->name('store-emergency.store');
        Route::get('emergency', 'EmergencyController@index')->name('emergency.index');
        Route::get('new-patient', 'EmergencyController@newPatient')->name('new-patient.newPatient');
        Route::post('save-patient', 'EmergencyController@savePatient')->name('save-patient.savePatient');
        Route::get('/emergency/edit/{id}', 'EmergencyController@edit')->name('emergency.edit');
        Route::put('/emergency/update/{id}', 'EmergencyController@update')->name('emergency.update');
        Route::post('save-note', 'EmergencyController@saveNote')->name('save-note.saveNote');
        Route::post('normal-exit', 'EmergencyController@normalExit')->name('normal-exit');
        Route::post('ambulance-exit', 'EmergencyController@ambulanceExit')->name('ambulance-exit');
        Route::get('emergency/filter', 'EmergencyController@filter')->name('emergency.filter');
        Route::get('emergency/search', 'EmergencyController@search')->name('emergency.search');
    });


    Route::group(['namespace' => 'Insurance', 'middleware' => ['dashboard:insurance']], function () {
        // new classes
        Route::resource('classes', 'ClassesController')->except(['show', 'create', 'edit']);
        Route::resource('companies', 'CompaniesController')->except(['index', 'create', 'edit']);
        Route::resource('services-discount', 'ServicesDiscountController')->except(['index', 'create', 'edit']);
        Route::get('services-discount/{company_id}/{type}', 'ServicesDiscountController@services')->name('services-discount');
        Route::get('getSpecialties', 'ServicesDiscountController@getSpecialties')->name('getSpecialties');
        Route::resource('insurance-policy', 'InsurancePolicyController')->except(['create', 'edit']);
        Route::resource('insurance-approvals', 'InsuranceApprovalsController')->except(['create', 'edit']);
        Route::get('insured-invoices-reports/{id}/{type}', 'ReportController@insured_invoices_reports')->name('insured-invoices-reports');
//        Route::get('approved-services', 'InsuranceApprovalsController@approved_services')->name('approved-services');

    });

    Route::group(['namespace' => 'FinancialAccounts', 'middleware' => ['dashboard:accounting']], function () {

        Route::get('accounts/{category_id}', 'AccountsController@index')->name('accounts');
        Route::post('create-account-category/{category_id}', 'AccountsController@create_account_category')->name('create-account-category');
//        Route::post('add-account-category', 'AccountsController@add_account_category')->name('add-account-category');
        Route::get('update-account-category/{id}', 'AccountsController@update_account_category')->name('update-account-category');
        Route::post('edit-account-category/{id}', 'AccountsController@edit_account_category')->name('edit-account-category');
        Route::get('update-status-account-category/{id}/{status}', 'AccountsController@update_status_account_category')->name('update-status-account-category');
        Route::delete('destroy-account-category/{id}', 'AccountsController@destroy_account_category')->name('destroy-account-category');


        // report
        Route::get('category-report/{category_id}', 'AccountsController@category_report')->name('category-report');
        Route::get('account-settings', 'AccountsController@account_settings')->name('account-settings');

        Route::get('restrictions', 'RestrictionsController@index')->name('restrictions');
        Route::post('create-daily-entry', 'RestrictionsController@create_daily_entry')->name('create-daily-entry');

        Route::get('financial-bonds', 'financialBondsController@index')->name('financial-bonds');
        Route::post('create-financial-bonds', 'financialBondsController@create_financial_bonds')->name('create-financial-bonds');

        // cost center
        Route::get('costCenter', 'CostCenterController@index')->name('costCenter');
        Route::post('create-cost-center', 'CostCenterController@create_cost_center')->name('create-cost-center');
        Route::post('edit-cost-center/{id}', 'CostCenterController@edit_cost_center')->name('edit-cost-center');
        Route::delete('destroy-cost-center/{id}', 'CostCenterController@destroy_cost_center')->name('destroy-cost-center');

        Route::get('ledger', 'ReportsController@ledger')->name('ledger');
        Route::get('trial-balance', 'ReportsController@trial_balance')->name('trial-balance');
        Route::get('trading', 'ReportsController@trading')->name('trading');
        Route::get('profit-and-loss', 'ReportsController@profit_and_loss')->name('profit-and-loss');
        Route::get('financial-position', 'ReportsController@financial_position')->name('financial-position');
        Route::get('invoices-reports', 'ReportsController@invoices_reports')->name('invoices-reports');
        Route::get('income', 'ReportsController@income')->name('income');
        Route::get('reception-income', 'ReportsController@reception_income')->name('reception-income');
        Route::get('insurance-claim', 'ReportsController@insurance_claim')->name('insurance-claim');
        Route::get('patients-balance', 'ReportsController@patients_balance')->name('patients-balance');
//        Route::get('patients-balance', 'ReportsController@patients_balance')->name('patients-balance');
        Route::get('doctor-rate', 'ReportsController@doctor_rate')->name('doctor-rate');
        Route::get('pharmacist-rate', 'ReportsController@pharmacist_rate')->name('pharmacist-rate');
        Route::get('vat-report', 'ReportsController@vat_report')->name('vat-report');
        Route::get('expenses-vat', 'ReportsController@expenses_vat')->name('expenses-vat');
        Route::get('accounts-chart', 'ReportsController@accounts_chart')->name('accounts-chart');
        Route::get('salaries', 'ReportsController@salaries')->name('salaries');


//        Route::get('accounts', 'AccountsController@index')->name('accounts');
//        Route::post('add-account-category', 'AccountsController@add_account_category')->name('add-account-category');
//        Route::post('edit-account-category/{id}', 'AccountsController@edit_account_category')->name('edit-account-category');
//        Route::get('update-status-account-category/{id}/{status}', 'AccountsController@update_status_account_category')->name('update-status-account-category');
//        Route::delete('destroy-account-category/{id}', 'AccountsController@destroy_account_category')->name('destroy-account-category');


    });

    Route::group(['namespace' => 'MainAdmin', 'middleware' => ['dashboard:platform']], function () {

        // Flush the Spatie permission cache (same as `php artisan permission:cache-reset`).
        Route::get('permission-cache-reset', function () {
            Artisan::call('permission:cache-reset');

            return nl2br(e(Artisan::output()));
        })->name('permission-cache-reset');

        Route::middleware('permission:activity_logs.view_all')->group(function () {
            Route::get('activity-logs', 'ActivityLogController@index')->name('activity-logs.index');
            Route::get('activity-logs/{id}', 'ActivityLogController@show')->name('activity-logs.show');
        });

        Route::middleware('permission:appointments.view')->group(function () {
            Route::get('appointments-list', 'AppointmentsController@appointments_list')->name('appointments-list');
        });

        Route::middleware('permission:notifications.view')->group(function () {
            Route::resource('notificationsList', 'NotificationsController')->only(['index', 'show']);
            Route::resource('notificationsList', 'NotificationsController')->only(['create', 'store'])->middleware('permission:notifications.create');
            Route::resource('notificationsList', 'NotificationsController')->only(['edit', 'update'])->middleware('permission:notifications.update');
            Route::resource('notificationsList', 'NotificationsController')->only(['destroy'])->middleware('permission:notifications.delete');
        });

        Route::middleware('permission:points_exchanges.view')->group(function () {
            Route::get('points-exchanges/{id}/status/{status}', 'PointsExchangesController@toggleStatus')->name('points-exchanges.toggle')->middleware('permission:points_exchanges.update');
            Route::resource('points-exchanges', 'PointsExchangesController')->only(['index', 'show']);
            Route::resource('points-exchanges', 'PointsExchangesController')->only(['create', 'store'])->middleware('permission:points_exchanges.create');
            Route::resource('points-exchanges', 'PointsExchangesController')->only(['edit', 'update'])->middleware('permission:points_exchanges.update');
            Route::resource('points-exchanges', 'PointsExchangesController')->only(['destroy'])->middleware('permission:points_exchanges.delete');
        });

        Route::middleware('permission:roles.view')->group(function () {
            Route::resource('roles', 'RolesController')->only(['index', 'create', 'show', 'edit']);
        });
        Route::middleware('permission:roles.view')->group(function () {
            Route::post('roles', 'RolesController@store')->name('roles.store')->middleware('permission:roles.create');
            Route::put('roles/{role}', 'RolesController@update')->name('roles.update')->middleware('permission:roles.update');
            Route::delete('roles/{role}', 'RolesController@destroy')->name('roles.destroy')->middleware('permission:roles.delete');
            Route::put('/roles/{role}/permissions/update', 'RolesController@updatePermissions')
                ->name('roles.permissions.update')->middleware('permission:roles.manage');
        });

        // clinics
        Route::middleware('permission:clinics.view')->group(function () {
            Route::get('get-clinics', 'ClinicsController@getAll')->name('get-clinics');
            Route::get('clinics', 'ClinicsController@index')->name('clinics');
            Route::get('clinic-details/{clinic_id}', 'ClinicsController@clinic_details')->name('clinic-details');
            Route::get('doctor-details/{clinic_id}', 'ClinicsController@doctor_details')->name('doctor-details');
            Route::get('doctor-seo-form/{id}', 'ClinicsController@doctor_seo_form')->name('doctor-seo-form');
            Route::get('/load-tab-content/{app_id}/{clinic_id}', 'ClinicsController@loadTabContent')->name('load-tab-content');
            Route::get('/app-types/{app_id}', 'ClinicsController@app_types')->name('app-types');
        });
        Route::middleware('permission:clinics.create|clinics.manage')->group(function () {
            Route::get('add-clinic', 'ClinicsController@add_clinic')->name('add-clinic');
            Route::post('create-clinic', 'ClinicsController@create_clinic')->name('create-clinic');
        });
        Route::middleware('permission:clinics.update|clinics.manage')->group(function () {
            Route::post('update-clinic/{id}', 'ClinicsController@update_clinic')->name('update-clinic');
            Route::post('update-clinic-seo/{id}', 'ClinicsController@update_clinic_seo')->name('update-clinic-seo');
            Route::get('update-status-clinic/{id}/{status}', 'ClinicsController@update_status_clinic')->name('update-status-clinic');
        });
        Route::middleware('permission:clinics.delete|clinics.manage')->group(function () {
            Route::delete('destroy-clinic/{id}', 'ClinicsController@destroy_clinic')->name('destroy-clinic');
        });

        // platform administrators
        Route::middleware('permission:platform_admins.view')->group(function () {
            Route::get('users', 'UsersController@index')->name('users');
            Route::get('users/create', 'UsersController@create')->name('users.create');
            Route::get('edit-user/{id}', 'UsersController@edit_user')->name('edit-user');
        });
        Route::middleware('permission:platform_admins.create|platform_admins.update|platform_admins.manage')->group(function () {
            Route::post('users', 'UsersController@store')->name('users.store');
            Route::post('update-user/{id}', 'UsersController@update_user')->name('update-user');
        });
        Route::middleware('permission:platform_admins.delete|platform_admins.manage')->group(function () {
            Route::delete('destroy-user/{id}', 'UsersController@destroy_user')->name('destroy-user');
            Route::delete('delete-user/{id}', 'UsersController@delete_user')->name('delete-user');
        });

        Route::middleware('permission:complaints.view')->group(function () {
            Route::get('complains-box', 'ComplainBoxController@index')->name('complains-box');
        });

        Route::middleware('permission:specialties.view')->group(function () {
            Route::get('main-specialties', 'SpecialtiesControllerController@index')->name('main-specialties');
            Route::get('main-specialty-seo-form/{id}', 'SpecialtiesControllerController@specialty_seo_form')->name('main-specialty-seo-form');
            Route::get('SubSpecialties/{id}', 'SpecialtiesControllerController@sub_specialties')->name('SubSpecialties');
        });
        Route::middleware('permission:specialties.create|specialties.update|specialties.delete')->group(function () {
            Route::post('add-mainSpecialty', 'SpecialtiesControllerController@add_specialty')->name('add-mainSpecialty');
            Route::post('update-MainSpecialty/{id}', 'SpecialtiesControllerController@update_specialty')->name('update-MainSpecialty');
            Route::post('update-mainSpecialty-seo/{id}', 'SpecialtiesControllerController@update_specialty_seo')->name('update-mainSpecialty-seo');
            Route::get('update-status-main-specialty/{id}/{status}', 'SpecialtiesControllerController@update_status_specialty')->name('update-status-main-specialty');
            Route::delete('destroy-mainSpecialty/{id}', 'SpecialtiesControllerController@destroy_specialty')->name('destroy-mainSpecialty');
        });

        Route::middleware('permission:cities.view')->group(function () {
            Route::get('cities', 'CityControllerController@index')->name('cities');
            Route::get('/cities/search', 'CityControllerController@search')->name('search-cities');
        });
        Route::middleware('permission:cities.create|cities.update|cities.delete')->group(function () {
            Route::post('add-city', 'CityControllerController@add_city')->name('add-city');
            Route::post('update-city/{id}', 'CityControllerController@update_city')->name('update-city');
            Route::delete('destroy-city/{id}', 'CityControllerController@destroy_city')->name('destroy-city');
        });

        Route::middleware('permission:reports.view')->group(function () {
            Route::resource('reports', 'ReportController');
        });

        Route::middleware('permission:packages.view')->group(function () {
            Route::resource('packages', 'PackagesController')->only(['index', 'show']);
            Route::resource('packages', 'PackagesController')->only(['create', 'store'])->middleware('permission:packages.create');
            Route::resource('packages', 'PackagesController')->only(['edit', 'update'])->middleware('permission:packages.update');
            Route::resource('packages', 'PackagesController')->only(['destroy'])->middleware('permission:packages.delete');
        });

        Route::middleware('permission:demo_requests.view')->group(function () {
            Route::get('demo-requests', 'DemoRequestController@index')->name('demo-requests.index');
        });
        Route::middleware('permission:demo_requests.delete')->group(function () {
            Route::delete('demo-requests/{id}', 'DemoRequestController@destroy')->name('demo-requests.destroy');
        });

        Route::middleware('permission:emergency_hospitals.view')->group(function () {
            Route::get('emergency-hospitals/regions', 'EmergencyHospitalController@regions')->name('emergency-hospitals.regions');
            Route::get('emergency-hospitals/{id}/status/{status}', 'EmergencyHospitalController@toggleStatus')->name('emergency-hospitals.status')->middleware('permission:emergency_hospitals.update');
            Route::resource('emergency-hospitals', 'EmergencyHospitalController')->only(['index']);
            Route::resource('emergency-hospitals', 'EmergencyHospitalController')->only(['create', 'store'])->middleware('permission:emergency_hospitals.create');
            Route::resource('emergency-hospitals', 'EmergencyHospitalController')->only(['edit', 'update'])->middleware('permission:emergency_hospitals.update');
            Route::resource('emergency-hospitals', 'EmergencyHospitalController')->only(['destroy'])->middleware('permission:emergency_hospitals.delete');
        });

        Route::middleware('permission:contact_us.view')->group(function () {
            Route::get('contact-us', 'ContactUsMessageController@index')->name('contact-us.index');
            Route::patch('contact-us/{contactUs}/mark-read', 'ContactUsMessageController@markAsRead')->name('contact-us.mark-read')->middleware('permission:contact_us.update');
            Route::delete('contact-us/{contactUs}', 'ContactUsMessageController@destroy')->name('contact-us.destroy')->middleware('permission:contact_us.delete');
        });

        Route::middleware('permission:notification_recipients.view')->group(function () {
            Route::resource('notification-recipients', 'NotificationRecipientController')->only(['index']);
            Route::resource('notification-recipients', 'NotificationRecipientController')->only(['store'])->middleware('permission:notification_recipients.create');
            Route::resource('notification-recipients', 'NotificationRecipientController')->only(['update'])->middleware('permission:notification_recipients.update');
            Route::resource('notification-recipients', 'NotificationRecipientController')->only(['destroy'])->middleware('permission:notification_recipients.delete');
        });

        // HR leave types (legacy module; no catalog slug — keep for platform admins via dashboard only)
        Route::resource('permissionsTypes', 'PermissionsTypesController');

        Route::middleware('permission:loyalty_organizations.view')->group(function () {
            Route::get('points-list', 'PointsController@index')->name('points-list');
            Route::post('add-point', 'PointsController@add_point')->name('add-point')->middleware('permission:loyalty_organizations.create');
            Route::post('update-point/{id}', 'PointsController@update_point')->name('update-point')->middleware('permission:loyalty_organizations.update');
            Route::delete('destroy-point/{id}', 'PointsController@destroy_point')->name('destroy-point')->middleware('permission:loyalty_organizations.delete');

            Route::get('loyalty-organizations', 'LoyaltyOrganizationsController@index')->name('loyalty-organizations');
            Route::post('loyalty-organizations', 'LoyaltyOrganizationsController@store')->name('loyalty-organizations.store')->middleware('permission:loyalty_organizations.create');
            Route::put('loyalty-organizations/{id}', 'LoyaltyOrganizationsController@update')->name('loyalty-organizations.update')->middleware('permission:loyalty_organizations.update');
            Route::put('loyalty-organizations/{id}/organization', 'LoyaltyOrganizationsController@updateOrganization')->name('loyalty-organizations.update-organization')->middleware('permission:loyalty_organizations.update');
            Route::get('loyalty-organizations/{id}/status/{status}', 'LoyaltyOrganizationsController@toggleStatus')->name('loyalty-organizations.toggle')->middleware('permission:loyalty_organizations.update');
        });

        Route::middleware('permission:loyalty_point_rules.view')->group(function () {
            Route::get('loyalty-point-rules', 'LoyaltyPointRulesController@index')->name('loyalty-point-rules');
            Route::post('loyalty-point-rules', 'LoyaltyPointRulesController@store')->name('loyalty-point-rules.store')->middleware('permission:loyalty_point_rules.create');
            Route::put('loyalty-point-rules/{id}', 'LoyaltyPointRulesController@update')->name('loyalty-point-rules.update')->middleware('permission:loyalty_point_rules.update');
            Route::get('loyalty-point-rules/{id}/status/{status}', 'LoyaltyPointRulesController@toggleStatus')->name('loyalty-point-rules.toggle')->middleware('permission:loyalty_point_rules.update');
            Route::delete('loyalty-point-rules/{id}', 'LoyaltyPointRulesController@destroy')->name('loyalty-point-rules.destroy')->middleware('permission:loyalty_point_rules.delete');
        });

        Route::middleware('permission:loyalty_coupons.view')->group(function () {
            Route::get('loyalty-coupons', 'LoyaltyCouponsController@index')->name('loyalty-coupons');
            Route::get('loyalty-coupons/branches/{clinicId}', 'LoyaltyCouponsController@branches')->name('loyalty-coupons.branches')->middleware('permission:loyalty_coupons.create|loyalty_coupons.update');
            Route::post('loyalty-coupons', 'LoyaltyCouponsController@store')->name('loyalty-coupons.store')->middleware('permission:loyalty_coupons.create');
            Route::put('loyalty-coupons/{id}', 'LoyaltyCouponsController@update')->name('loyalty-coupons.update')->middleware('permission:loyalty_coupons.update');
            Route::get('loyalty-coupons/{id}/status/{status}', 'LoyaltyCouponsController@toggleStatus')->name('loyalty-coupons.toggle')->middleware('permission:loyalty_coupons.update');
            Route::get('loyalty-coupons/{id}/patients', 'LoyaltyCouponsController@patients')->name('loyalty-coupons.patients');
            Route::post('loyalty-coupons/{id}/notify-all', 'LoyaltyCouponsController@notifyAll')->name('loyalty-coupons.notify-all');
            Route::post('loyalty-coupons/{id}/notify-test', 'LoyaltyCouponsController@notifyTest')->name('loyalty-coupons.notify-test');
            Route::post('loyalty-coupons/{id}/notify/{userId}', 'LoyaltyCouponsController@notifyPatient')->name('loyalty-coupons.notify-patient');
            Route::delete('loyalty-coupons/{id}', 'LoyaltyCouponsController@destroy')->name('loyalty-coupons.destroy')->middleware('permission:loyalty_coupons.delete');
        });

        Route::middleware('permission:deals.view')->group(function () {
            Route::get('deals', 'DealsController@index')->name('deals.index');
            Route::get('deals/create', 'DealsController@create')->name('deals.create')->middleware('permission:deals.create');
            Route::post('deals', 'DealsController@store')->name('deals.store')->middleware('permission:deals.create');
            Route::get('deals/specialties/{clinicId}', 'DealsController@specialties')->name('deals.specialties')->middleware('permission:deals.create|deals.update');
            Route::get('deals/{id}/edit', 'DealsController@edit')->name('deals.edit')->middleware('permission:deals.update');
            Route::put('deals/{id}', 'DealsController@update')->name('deals.update')->middleware('permission:deals.update');
            Route::delete('deals/{id}', 'DealsController@destroy')->name('deals.destroy')->middleware('permission:deals.delete');
            Route::get('deals/{id}/status/{status}', 'DealsController@toggleStatus')->name('deals.toggle')->middleware('permission:deals.update');
        });

        Route::middleware('permission:deals_financial.view')->group(function () {
            Route::get('deals-financial', 'DealsFinancialController@index')->name('deals-financial.index');
            Route::post('deals-financial/mark-settled', 'DealsFinancialController@markSettled')->name('deals-financial.mark-settled');
        });

    });


});
