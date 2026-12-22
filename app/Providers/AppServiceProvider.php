<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\Relation;
use App\Models\Scale;
use App\Models\Thermometer;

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
        Carbon::setLocale('id');

        Relation::morphMap([
            'scale' => Scale::class,
            'thermometer' => Thermometer::class,
            'rm_arrival' => \App\Models\DetailRmArrival::class,
            'thawing' => \App\Models\DetailThawing::class,
            'emulsion' => \App\Models\HeaderEmulsionMaking::class,
            'process_prod' => \App\Models\DetailProcessProd::class,
            'stuffer' => \App\Models\DetailWeightStuffer::class,
            'smoke_house' => \App\Models\DetailSmokeHouse::class,
            'packaging_verif' => \App\Models\DetailPackagingVerif::class,
            'md_product' => \App\Models\DetailMdProduct::class,
            'boiling_tank' => \App\Models\DetailBoilingTank::class,
            'steamer' => \App\Models\SteamerCookingDetail::class,
            'siomay' => \App\Models\ReportSiomay::class,
        ]);
    }
}