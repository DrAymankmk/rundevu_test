<?php

namespace App\Providers;

use App\Models\ContactUs;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use App\Services\Seo\SeoResolver;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        require_once app_path('helpers.php');

        $this->app->singleton(\App\Services\Frontend\WebsiteLinkCatalog::class);
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        if (! $this->app->runningInConsole()) {
            $rootUrl = request()->getSchemeAndHttpHost();
            if ($rootUrl !== '') {
                URL::forceRootUrl($rootUrl);
            }
        }

        if (! function_exists('proc_open')) {
            config([
                'media-library.image_optimizers' => [],
                'media-library.queue_conversions_by_default' => false,
            ]);
        }

        Paginator::useBootstrap();

        Blade::if('clinicModule', function (string $module) {
            return clinic_has_module($module);
        });

        // Refresh sidebar badges as soon as a message / complaint changes.
        $forgetSidebarCounts = fn () => \Illuminate\Support\Facades\Cache::forget('sidebar_badge_counts');
        foreach ([ContactUs::class, \App\Models\ComplaintBox::class] as $badgeModel) {
            $badgeModel::saved($forgetSidebarCounts);
            $badgeModel::deleted($forgetSidebarCounts);
        }

        View::composer('layout_new.partials.sidebar', function ($view) {
            // Badge counts are cached briefly so the sidebar doesn't hit the DB on every page load.
            $counts = \Illuminate\Support\Facades\Cache::remember('sidebar_badge_counts', 60, function () {
                $counts = ['contact' => 0, 'complaints' => 0];
                try {
                    $counts['contact'] = ContactUs::query()->unread()->count();
                    $counts['complaints'] = \App\Models\ComplaintBox::query()->whereNull('reply')->count();
                } catch (\Throwable $e) {
                    // table missing (fresh install / migrations pending) – keep zero badges
                }
                return $counts;
            });

            $view->with('unreadContactUsCount', $counts['contact']);
            $view->with('unrepliedComplaintsCount', $counts['complaints']);
        });

        View::composer('frontend.layout.app', function ($view) {
            $data = $view->getData();
            $seo = $data['seo'] ?? app(SeoResolver::class)->defaults();
            if (empty($seo['lcp_image']) && function_exists('frontend_breadcrumb_image')) {
                $seo['lcp_image'] = frontend_breadcrumb_image();
            }
            $view->with('seo', $seo);
        });
    }
}
