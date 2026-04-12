<?php

namespace App\Http\Controllers\Api\V1;

use RuntimeException;
use Illuminate\Http\JsonResponse;
use App\Services\LencoService;
use App\Services\CheckoutService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Checkout\CreateMembershipCheckoutRequest;

class MembershipCheckoutController extends Controller
{
    public function create(CreateMembershipCheckoutRequest $request, CheckoutService $checkoutService, LencoService $lencoService): JsonResponse
    {
        $payload = $request->validated();

        if ($payload['paymentMethod'] === 'physical') {
            $membership = $checkoutService->createManualMembership($payload);

            return response()->json([
                'membershipReference' => $membership->reference,
                'paymentStatus' => $membership->payment_status,
                'message' => 'Your membership request has been received. MGI will confirm your physical payment manually.',
            ], 201);
        }

        try {
            $created = $checkoutService->createPendingMembership($payload);
            $widgetIntent = $lencoService->buildWidgetIntent(
                $created['paymentIntent'],
                [$payload['paymentMethod']],
            );

            return response()->json([
                ...$widgetIntent,
                'membershipReference' => $created['membership']->reference,
            ], 201);
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 500);
        }
    }
}
