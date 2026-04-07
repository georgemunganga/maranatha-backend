<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\AdminSettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function __construct(
        private readonly AdminSettingsService $settingsService,
    ) {
    }

    public function show(): JsonResponse
    {
        return response()->json($this->settingsService->show());
    }

    public function update(Request $request): JsonResponse
    {
        $payload = $request->validate([
            'buyerTypes' => ['required', 'array', 'min:1'],
            'buyerTypes.*' => ['required', 'string', 'max:64'],
            'siteCurrency' => ['required', 'string', 'size:3'],
            'usdToSiteRate' => ['required', 'numeric', 'min:0.0001'],
            'walkInEmailDomain' => ['required', 'string', 'max:255'],
            'sellerDepositPhone' => ['required', 'string', 'max:32'],
        ]);

        return response()->json($this->settingsService->update($payload));
    }
}
