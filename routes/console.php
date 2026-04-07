<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use App\Services\CatalogImportService;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('catalog:import', function (CatalogImportService $catalogImportService) {
    $results = $catalogImportService->importFromConfig();

    $this->info('Catalog import complete.');
    $this->table(
        ['Products', 'Variants', 'Events', 'Ticket Types', 'Pricing Rounds'],
        [[
            $results['products'],
            $results['variants'],
            $results['events'],
            $results['ticketTypes'],
            $results['pricingRounds'],
        ]]
    );
})->purpose('Import the config catalog into database-backed catalog tables');
