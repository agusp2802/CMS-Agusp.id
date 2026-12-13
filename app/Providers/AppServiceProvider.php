<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Menu;
use App\Models\Setting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Carbon::setLocale('id');

        View::composer(['layouts.app', 'blog.*', 'store.*', 'home.*', 'customer.*'], function ($view) {
            $attrs = request()->attributes;
            $shared = $attrs->get('view_shared') ?? (Schema::hasTable('settings') ? [
                'site' => $site = Setting::current(),
                'theme' => \App\Support\Theme::current($site),
                'headerMenu' => Menu::where('location', 'header')->with('items')->first()?->items ?? collect(),
                'footerMenu' => Menu::where('location', 'footer')->with('items')->first()?->items ?? collect(),
                'navCategories' => Category::orderBy('name')->get(),
            ] : ['site' => $s = new Setting(['site_name' => config('app.name')]), 'theme' => new \App\Support\Theme('prism'), 'headerMenu' => collect(), 'footerMenu' => collect(), 'navCategories' => collect()]);
            $attrs->set('view_shared', $shared);
            $view->with($shared);
        });
    }
}
