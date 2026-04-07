<?php

namespace App\Services\Admin;

use App\Services\AppSettingsService;

class AdminSettingsService
{
    public function __construct(
        private readonly AppSettingsService $appSettingsService,
    ) {
    }

    public function show(): array
    {
        return [
            'settings' => $this->appSettingsService->businessSettings(),
        ];
    }

    public function update(array $payload): array
    {
        return [
            'message' => 'Business settings updated.',
            'settings' => $this->appSettingsService->updateBusinessSettings($payload),
        ];
    }
}
