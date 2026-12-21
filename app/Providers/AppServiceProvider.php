<?php

namespace App\Providers;

use App\Models\SeoPage;
use App\Models\Setting;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {

        RateLimiter::for('contact-inquiry', function (Request $request) {
            $max = (int) config('inquiry.rate_limit_max_attempts', 5);
            $minutes = (int) config('inquiry.rate_limit_decay_minutes', 10);

            return Limit::perMinutes($minutes, $max)
                ->by($request->ip())
                ->response(function (Request $request) {
                    return back()
                        ->withErrors(['rate_limit' => __('general.contact_rate_limited')])
                        ->withInput($request->except(['website', '_form_rendered_at', 'cf-turnstile-response']));
                });
        });

        View::composer('front.layouts.footer', fn($view) => $view->with('setting', Setting::first()));

        View::composer('*', function ($view) {

            $routeName = request()->route()?->getName();

            if (!$routeName)
                return;

            $fallbacks = config('seo.route_fallbacks', []);
            $seoKey = $fallbacks[$routeName] ?? $routeName;

            $locale = app()->getLocale();
            $cacheKey = "seo_page:{$seoKey}:{$locale}";

            $seo = Cache::remember(
                $cacheKey,
                now()->addHour(),
                fn() => SeoPage::where('page', $seoKey)
                    ->where('locale', $locale)
                    ->first()
            );

            $view->with('seo', $seo);
        });
    }
}
