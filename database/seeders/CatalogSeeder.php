<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Services\CatalogImportService;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        app(CatalogImportService::class)->importFromConfig();
    }
}
