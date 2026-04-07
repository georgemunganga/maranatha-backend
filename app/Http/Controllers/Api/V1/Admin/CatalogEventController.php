<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Models\CatalogEvent;
use InvalidArgumentException;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use App\Models\CatalogEventTicketRound;
use App\Models\CatalogEventTicketType;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Services\Admin\AdminCatalogService;

class CatalogEventController extends Controller
{
    public function options(AdminCatalogService $catalogService): JsonResponse
    {
        return response()->json([
            'data' => $catalogService->manualSaleEvents(),
        ]);
    }

    public function index(Request $request, AdminCatalogService $catalogService): JsonResponse
    {
        return response()->json($catalogService->events($request->query()));
    }

    public function store(Request $request, AdminCatalogService $catalogService): JsonResponse
    {
        $event = $catalogService->saveEvent($this->validatedEvent($request));

        return response()->json([
            'message' => 'Event created successfully.',
            'event' => $catalogService->event($event),
        ], 201);
    }

    public function show(CatalogEvent $event, AdminCatalogService $catalogService): JsonResponse
    {
        return response()->json(['event' => $catalogService->event($event)]);
    }

    public function update(Request $request, CatalogEvent $event, AdminCatalogService $catalogService): JsonResponse
    {
        $updated = $catalogService->saveEvent($this->validatedEvent($request, $event), $event);

        return response()->json([
            'message' => 'Event updated successfully.',
            'event' => $catalogService->event($updated),
        ]);
    }

    public function archive(CatalogEvent $event, AdminCatalogService $catalogService): JsonResponse
    {
        $updated = $catalogService->archiveEvent($event);

        return response()->json([
            'message' => 'Event archived successfully.',
            'event' => $catalogService->event($updated),
        ]);
    }

    public function restore(CatalogEvent $event, AdminCatalogService $catalogService): JsonResponse
    {
        $updated = $catalogService->restoreEvent($event);

        return response()->json([
            'message' => 'Event restored successfully.',
            'event' => $catalogService->event($updated),
        ]);
    }

    public function storeTicketType(Request $request, CatalogEvent $event, AdminCatalogService $catalogService): JsonResponse
    {
        $catalogService->saveTicketType($event, $this->validatedTicketType($request, $event));

        return response()->json([
            'message' => 'Ticket type created successfully.',
            'event' => $catalogService->event($event->fresh()),
        ], 201);
    }

    public function updateTicketType(
        Request $request,
        CatalogEvent $event,
        CatalogEventTicketType $ticketType,
        AdminCatalogService $catalogService
    ): JsonResponse {
        abort_unless($ticketType->event_id === $event->id, 404);

        $catalogService->saveTicketType($event, $this->validatedTicketType($request, $event, $ticketType), $ticketType);

        return response()->json([
            'message' => 'Ticket type updated successfully.',
            'event' => $catalogService->event($event->fresh()),
        ]);
    }

    public function archiveTicketType(
        CatalogEvent $event,
        CatalogEventTicketType $ticketType,
        AdminCatalogService $catalogService
    ): JsonResponse {
        abort_unless($ticketType->event_id === $event->id, 404);
        $catalogService->archiveTicketType($ticketType);

        return response()->json([
            'message' => 'Ticket type archived successfully.',
            'event' => $catalogService->event($event->fresh()),
        ]);
    }

    public function restoreTicketType(
        CatalogEvent $event,
        CatalogEventTicketType $ticketType,
        AdminCatalogService $catalogService
    ): JsonResponse {
        abort_unless($ticketType->event_id === $event->id, 404);
        $catalogService->restoreTicketType($ticketType);

        return response()->json([
            'message' => 'Ticket type restored successfully.',
            'event' => $catalogService->event($event->fresh()),
        ]);
    }

    public function storePricingRound(Request $request, CatalogEvent $event, AdminCatalogService $catalogService): JsonResponse
    {
        try {
            $catalogService->savePricingRound($event, $this->validatedRound($request, $event));
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['startsAt' => $exception->getMessage()]);
        }

        return response()->json([
            'message' => 'Pricing round created successfully.',
            'event' => $catalogService->event($event->fresh()),
        ], 201);
    }

    public function updatePricingRound(
        Request $request,
        CatalogEvent $event,
        CatalogEventTicketRound $round,
        AdminCatalogService $catalogService
    ): JsonResponse {
        abort_unless($round->event_id === $event->id, 404);

        try {
            $catalogService->savePricingRound($event, $this->validatedRound($request, $event, $round), $round);
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['startsAt' => $exception->getMessage()]);
        }

        return response()->json([
            'message' => 'Pricing round updated successfully.',
            'event' => $catalogService->event($event->fresh()),
        ]);
    }

    public function archivePricingRound(
        CatalogEvent $event,
        CatalogEventTicketRound $round,
        AdminCatalogService $catalogService
    ): JsonResponse {
        abort_unless($round->event_id === $event->id, 404);
        $catalogService->archivePricingRound($round);

        return response()->json([
            'message' => 'Pricing round archived successfully.',
            'event' => $catalogService->event($event->fresh()),
        ]);
    }

    public function restorePricingRound(
        CatalogEvent $event,
        CatalogEventTicketRound $round,
        AdminCatalogService $catalogService
    ): JsonResponse {
        abort_unless($round->event_id === $event->id, 404);
        $catalogService->restorePricingRound($round);

        return response()->json([
            'message' => 'Pricing round restored successfully.',
            'event' => $catalogService->event($event->fresh()),
        ]);
    }

    private function validatedEvent(Request $request, ?CatalogEvent $event = null): array
    {
        return $request->validate([
            'slug' => ['required', 'string', 'max:255', Rule::unique('catalog_events', 'slug')->ignore($event?->id)],
            'title' => ['required', 'string', 'max:255'],
            'summary' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'status' => ['required', Rule::in(['draft', 'active', 'archived', 'upcoming', 'completed'])],
            'isDefault' => ['nullable', 'boolean'],
            'timezone' => ['required', 'string', 'max:64'],
            'startDate' => ['nullable', 'date'],
            'startsAt' => ['nullable', 'date'],
            'endsAt' => ['nullable', 'date', 'after:startsAt'],
            'countdownStartsAt' => ['nullable', 'date'],
            'dateLabel' => ['nullable', 'string', 'max:255'],
            'timeLabel' => ['nullable', 'string', 'max:255'],
            'venueName' => ['nullable', 'string', 'max:255'],
            'venueAddress' => ['nullable', 'string', 'max:255'],
            'locationLabel' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
            'salesStartAt' => ['nullable', 'date'],
            'salesEndAt' => ['nullable', 'date', 'after:salesStartAt'],
            'aliases' => ['nullable', 'array'],
            'aliases.*' => ['string', 'max:255'],
            'sortOrder' => ['nullable', 'integer', 'min:0'],
        ]);
    }

    private function validatedTicketType(Request $request, CatalogEvent $event, ?CatalogEventTicketType $ticketType = null): array
    {
        return $request->validate([
            'code' => [
                'required',
                'string',
                'max:64',
                Rule::unique('catalog_event_ticket_types', 'code')
                    ->where(fn ($query) => $query->where('event_id', $event->id))
                    ->ignore($ticketType?->id),
            ],
            'label' => ['required', 'string', 'max:255'],
            'status' => ['required', Rule::in(['draft', 'active', 'archived'])],
            'priceStrategy' => ['required', Rule::in(['fixed', 'rounds'])],
            'fixedPriceCurrency' => ['nullable', 'string', 'max:8'],
            'fixedPriceAmount' => ['nullable', 'numeric', 'min:0'],
            'deliveryDescription' => ['nullable', 'string'],
            'sortOrder' => ['nullable', 'integer', 'min:0'],
        ]);
    }

    private function validatedRound(Request $request, CatalogEvent $event, ?CatalogEventTicketRound $round = null): array
    {
        return $request->validate([
            'code' => [
                'required',
                'string',
                'max:64',
                Rule::unique('catalog_event_ticket_rounds', 'code')
                    ->where(fn ($query) => $query->where('event_id', $event->id))
                    ->ignore($round?->id),
            ],
            'label' => ['required', 'string', 'max:255'],
            'publicLabel' => ['nullable', 'string', 'max:255'],
            'startsAt' => ['required', 'date'],
            'endsAt' => ['required', 'date'],
            'priceCurrency' => ['nullable', 'string', 'max:8'],
            'standardPriceAmount' => ['required', 'numeric', 'min:0'],
            'sortOrder' => ['nullable', 'integer', 'min:0'],
        ]);
    }
}
