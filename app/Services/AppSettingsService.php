<?php

namespace App\Services;

use App\Models\AppSetting;
use Illuminate\Support\Facades\Schema;

class AppSettingsService
{
    private const BUYER_TYPES = 'buyer_types';
    private const SITE_CURRENCY = 'site_currency';
    private const USD_TO_SITE_RATE = 'usd_to_site_rate';
    private const WALK_IN_EMAIL_DOMAIN = 'walk_in_email_domain';
    private const SELLER_DEPOSIT_PHONE = 'seller_deposit_phone';

    public function buyerTypes(): array
    {
        return array_values(array_map('strval', $this->getArray(
            self::BUYER_TYPES,
            config('mgi_catalog.buyer_types', ['individual', 'corporate', 'wholesale']),
        )));
    }

    public function siteCurrency(): string
    {
        return strtoupper((string) $this->getScalar(
            self::SITE_CURRENCY,
            config('mgi_catalog.currency.site', 'ZMW'),
        ));
    }

    public function usdToSiteRate(): float
    {
        return (float) $this->getScalar(
            self::USD_TO_SITE_RATE,
            config('mgi_catalog.currency.usd_to_zmw', 28),
        );
    }

    public function walkInEmailDomain(): string
    {
        return strtolower((string) $this->getScalar(
            self::WALK_IN_EMAIL_DOMAIN,
            'walkin.mgi.local',
        ));
    }

    public function sellerDepositPhone(): string
    {
        return (string) $this->getScalar(
            self::SELLER_DEPOSIT_PHONE,
            '+260972931526',
        );
    }

    public function businessSettings(): array
    {
        return [
            'buyerTypes' => $this->buyerTypes(),
            'siteCurrency' => $this->siteCurrency(),
            'usdToSiteRate' => $this->usdToSiteRate(),
            'walkInEmailDomain' => $this->walkInEmailDomain(),
            'sellerDepositPhone' => $this->sellerDepositPhone(),
        ];
    }

    public function updateBusinessSettings(array $payload): array
    {
        $this->put(self::BUYER_TYPES, array_values(array_map('strval', $payload['buyerTypes'] ?? [])));
        $this->put(self::SITE_CURRENCY, strtoupper((string) ($payload['siteCurrency'] ?? 'ZMW')));
        $this->put(self::USD_TO_SITE_RATE, (float) ($payload['usdToSiteRate'] ?? 28));
        $this->put(self::WALK_IN_EMAIL_DOMAIN, strtolower(trim((string) ($payload['walkInEmailDomain'] ?? 'walkin.mgi.local'))));
        $this->put(self::SELLER_DEPOSIT_PHONE, trim((string) ($payload['sellerDepositPhone'] ?? '+260972931526')));

        return $this->businessSettings();
    }

    private function getScalar(string $key, mixed $default): mixed
    {
        $value = $this->getValue($key);

        if ($value === null || is_array($value)) {
            return $default;
        }

        return $value;
    }

    private function getArray(string $key, array $default): array
    {
        $value = $this->getValue($key);

        return is_array($value) ? $value : $default;
    }

    private function getValue(string $key): mixed
    {
        if (! Schema::hasTable('app_settings')) {
            return null;
        }

        return AppSetting::query()->where('key', $key)->first()?->value;
    }

    private function put(string $key, mixed $value): void
    {
        if (! Schema::hasTable('app_settings')) {
            return;
        }

        AppSetting::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value],
        );
    }
}
