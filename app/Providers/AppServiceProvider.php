<?php

namespace App\Providers;

use TCG\Voyager\Facades\Voyager;
use App\Classes\PreviewFormField;
use App\Classes\VideoFormField;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        Voyager::addFormField(VideoFormField::class);
        Voyager::addFormField(PreviewFormField::class);
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        Voyager::useModel('Menu', \App\Models\Menu::class);
    }
}
