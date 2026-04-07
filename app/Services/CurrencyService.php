<?php

namespace App\Services;

class CurrencyService
{
    public function __construct(
        private readonly AppSettingsService $appSettingsService,
    ) {
    }

    public function siteCurrency(): string
    {
        return $this->appSettingsService->siteCurrency();
    }

    public function usdToZmwRate(): float
    {
        return $this->appSettingsService->usdToSiteRate();
    }

    public function convertUsdToCurrency(float $amountUsd, string $currency): float
    {
        $currency = strtoupper($currency);

        if ($currency === $this->siteCurrency()) {
            return round($amountUsd * $this->usdToZmwRate(), 2);
        }

        return round($amountUsd, 2);
    }
}
