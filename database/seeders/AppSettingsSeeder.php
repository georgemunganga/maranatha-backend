<?php

namespace Database\Seeders;

use App\Services\AppSettingsService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class AppSettingsSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('app_settings')) {
            return;
        }

        app(AppSettingsService::class)->updateBusinessSettings([
            'buyerTypes' => config('mgi_catalog.buyer_types', ['individual', 'corporate', 'wholesale']),
            'siteCurrency' => config('mgi_catalog.currency.site', 'ZMW'),
            'usdToSiteRate' => config('mgi_catalog.currency.usd_to_zmw', 28),
            'walkInEmailDomain' => 'walkin.mgi.local',
            'sellerDepositPhone' => '+260972931526',
        ]);
    }
}
