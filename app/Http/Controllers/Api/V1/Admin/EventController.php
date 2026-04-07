<?php

namespace App\Http\Controllers\Api\V1\Admin;

use Illuminate\Http\JsonResponse;
use App\Http\Controllers\Controller;
use App\Services\Admin\AdminCatalogService;

class EventController extends Controller
{
    public function index(AdminCatalogService $catalogService): JsonResponse
    {
        return response()->json([
            'data' => $catalogService->manualSaleEvents(),
        ]);
    }
}
