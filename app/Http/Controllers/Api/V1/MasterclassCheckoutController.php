<?php

namespace App\Http\Controllers\Api\V1;

use RuntimeException;
use Illuminate\Http\JsonResponse;
use App\Services\LencoService;
use App\Services\CheckoutService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Checkout\CreateMasterclassCheckoutRequest;

class MasterclassCheckoutController extends Controller
{
    public function create(CreateMasterclassCheckoutRequest $request, CheckoutService $checkoutService, LencoService $lencoService): JsonResponse
    {
        $payload = $request->validated();

        if ($payload['paymentMethod'] === 'physical') {
            $ticketPurchase = $checkoutService->createManualMasterclassRegistration($payload);

            return response()->json([
                'ticketReference' => $ticketPurchase->reference,
                'paymentStatus' => 'Pending Manual Confirmation',
                'message' => 'Your masterclass registration request has been received. MGI will confirm your physical payment manually.',
            ], 201);
        }

        try {
            $created = $checkoutService->createPendingMasterclassRegistration($payload);
            $widgetIntent = $lencoService->buildWidgetIntent(
                $created['paymentIntent'],
                [$payload['paymentMethod']],
            );

            return response()->json([
                ...$widgetIntent,
                'ticketReference' => $created['ticketPurchase']->reference,
            ], 201);
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 500);
        }
    }
}
