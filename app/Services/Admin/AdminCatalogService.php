<?php

namespace App\Services\Admin;

use App\Models\CatalogEvent;
use Carbon\CarbonImmutable;
use App\Models\CatalogProduct;
use App\Services\CatalogService;
use App\Services\CurrencyService;
use InvalidArgumentException;
use App\Models\CatalogEventTicketRound;
use App\Models\CatalogEventTicketType;
use Illuminate\Support\Facades\DB;
use App\Models\CatalogProductVariant;

class AdminCatalogService
{
    public function __construct(
        private readonly CatalogService $catalogService,
        private readonly CurrencyService $currencyService,
    ) {
    }

    public function products(array $filters = []): array
    {
        $search = strtolower(trim((string) ($filters['search'] ?? '')));
        $status = strtolower(trim((string) ($filters['status'] ?? 'all')));
        $type = strtolower(trim((string) ($filters['type'] ?? 'all')));
        $perPage = min(100, max(1, (int) ($filters['perPage'] ?? 20)));
        $page = max(1, (int) ($filters['page'] ?? 1));

        $query = CatalogProduct::query()->withCount('variants');

        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder
                    ->whereRaw('LOWER(title) like ?', ["%{$search}%"])
                    ->orWhereRaw('LOWER(slug) like ?', ["%{$search}%"]);
            });
        }

        if ($status !== '' && $status !== 'all') {
            $query->where('status', $status);
        }

        if ($type !== '' && $type !== 'all') {
            $query->where('type', $type);
        }

        $paginator = $query
            ->orderBy('sort_order')
            ->orderBy('id')
            ->paginate($perPage, ['*'], 'page', $page);

        return [
            'data' => collect($paginator->items())->map(fn (CatalogProduct $product): array => $this->serializeProductListItem($product))->all(),
            'meta' => [
                'currentPage' => $paginator->currentPage(),
                'lastPage' => $paginator->lastPage(),
                'perPage' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ];
    }

    public function product(CatalogProduct $product): array
    {
        return $this->serializeProductDetail($product->load(['variants' => fn ($query) => $query->orderBy('sort_order')->orderBy('id')]));
    }

    public function saveProduct(array $payload, ?CatalogProduct $product = null): CatalogProduct
    {
        $record = $product ?: new CatalogProduct();
        $record->fill([
            'type' => $payload['type'],
            'slug' => $payload['slug'],
            'title' => $payload['title'],
            'subtitle' => $payload['subtitle'] ?? null,
            'summary' => $payload['summary'] ?? null,
            'description' => $payload['description'] ?? null,
            'status' => $payload['status'],
            'allowed_buyer_types' => array_values($payload['allowedBuyerTypes'] ?? []),
            'sort_order' => (int) ($payload['sortOrder'] ?? 0),
        ]);
        $record->save();

        return $record->fresh();
    }

    public function saveProductVariant(CatalogProduct $product, array $payload, ?CatalogProductVariant $variant = null): CatalogProductVariant
    {
        $record = $variant ?: new CatalogProductVariant();
        $record->fill([
            'product_id' => $product->id,
            'code' => $payload['code'],
            'slug' => $payload['slug'],
            'label' => $payload['label'],
            'variant_type' => $payload['variantType'],
            'status' => $payload['status'],
            'price_currency' => strtoupper((string) $payload['priceCurrency']),
            'base_price_amount' => (float) $payload['basePriceAmount'],
            'fulfillment_mode' => $payload['fulfillmentMode'] ?? null,
            'fulfillment_description' => $payload['fulfillmentDescription'] ?? null,
            'sort_order' => (int) ($payload['sortOrder'] ?? 0),
        ]);
        $record->save();

        return $record->fresh();
    }

    public function archiveProduct(CatalogProduct $product): CatalogProduct
    {
        $product->forceFill(['status' => 'archived'])->save();

        return $product->fresh();
    }

    public function restoreProduct(CatalogProduct $product): CatalogProduct
    {
        $product->forceFill(['status' => 'active'])->save();

        return $product->fresh();
    }

    public function archiveProductVariant(CatalogProductVariant $variant): CatalogProductVariant
    {
        $variant->forceFill(['status' => 'archived'])->save();

        return $variant->fresh();
    }

    public function restoreProductVariant(CatalogProductVariant $variant): CatalogProductVariant
    {
        $variant->forceFill(['status' => 'active'])->save();

        return $variant->fresh();
    }

    public function events(array $filters = []): array
    {
        $search = strtolower(trim((string) ($filters['search'] ?? '')));
        $status = strtolower(trim((string) ($filters['status'] ?? 'all')));
        $timing = strtolower(trim((string) ($filters['timing'] ?? 'all')));
        $perPage = min(100, max(1, (int) ($filters['perPage'] ?? 20)));
        $page = max(1, (int) ($filters['page'] ?? 1));

        $query = CatalogEvent::query()
            ->withCount(['ticketTypes', 'pricingRounds']);

        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $builder
                    ->whereRaw('LOWER(title) like ?', ["%{$search}%"])
                    ->orWhereRaw('LOWER(slug) like ?', ["%{$search}%"]);
            });
        }

        if ($status !== '' && $status !== 'all') {
            $query->where('status', $status);
        }

        if ($timing === 'upcoming') {
            $query->whereDate('start_date', '>=', now()->toDateString());
        } elseif ($timing === 'past') {
            $query->whereDate('start_date', '<', now()->toDateString());
        }

        $paginator = $query
            ->orderByDesc('is_default')
            ->orderBy('start_date')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->paginate($perPage, ['*'], 'page', $page);

        return [
            'data' => collect($paginator->items())->map(fn (CatalogEvent $event): array => $this->serializeEventListItem($event))->all(),
            'meta' => [
                'currentPage' => $paginator->currentPage(),
                'lastPage' => $paginator->lastPage(),
                'perPage' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ];
    }

    public function event(CatalogEvent $event): array
    {
        return $this->serializeEventDetail($event->load([
            'ticketTypes' => fn ($query) => $query->orderBy('sort_order')->orderBy('id'),
            'pricingRounds' => fn ($query) => $query->withTrashed()->orderBy('sort_order')->orderBy('id'),
        ]));
    }

    public function saveEvent(array $payload, ?CatalogEvent $event = null): CatalogEvent
    {
        return DB::transaction(function () use ($payload, $event): CatalogEvent {
            if (! empty($payload['isDefault'])) {
                CatalogEvent::query()->where('is_default', true)->update(['is_default' => false]);
            }

            $record = $event ?: new CatalogEvent();
            $record->fill([
                'slug' => $payload['slug'],
                'title' => $payload['title'],
                'summary' => $payload['summary'] ?? null,
                'description' => $payload['description'] ?? null,
                'status' => $payload['status'],
                'is_default' => (bool) ($payload['isDefault'] ?? false),
                'timezone' => $payload['timezone'],
                'start_date' => $payload['startDate'] ?? null,
                'starts_at' => $payload['startsAt'] ?? null,
                'ends_at' => $payload['endsAt'] ?? null,
                'countdown_starts_at' => $payload['countdownStartsAt'] ?? null,
                'date_label' => $payload['dateLabel'] ?? null,
                'time_label' => $payload['timeLabel'] ?? null,
                'venue_name' => $payload['venueName'] ?? null,
                'venue_address' => $payload['venueAddress'] ?? null,
                'location_label' => $payload['locationLabel'] ?? null,
                'latitude' => $payload['latitude'] ?? null,
                'longitude' => $payload['longitude'] ?? null,
                'sales_start_at' => $payload['salesStartAt'] ?? null,
                'sales_end_at' => $payload['salesEndAt'] ?? null,
                'aliases' => array_values($payload['aliases'] ?? []),
                'sort_order' => (int) ($payload['sortOrder'] ?? 0),
            ]);
            $record->save();

            return $record->fresh();
        });
    }

    public function saveTicketType(CatalogEvent $event, array $payload, ?CatalogEventTicketType $ticketType = null): CatalogEventTicketType
    {
        $record = $ticketType ?: new CatalogEventTicketType();
        $record->fill([
            'event_id' => $event->id,
            'code' => $payload['code'],
            'label' => $payload['label'],
            'status' => $payload['status'],
            'price_strategy' => $payload['priceStrategy'],
            'fixed_price_currency' => strtoupper((string) ($payload['fixedPriceCurrency'] ?? 'ZMW')),
            'fixed_price_amount' => $payload['fixedPriceAmount'] ?? null,
            'delivery_description' => $payload['deliveryDescription'] ?? null,
            'sort_order' => (int) ($payload['sortOrder'] ?? 0),
        ]);
        $record->save();

        return $record->fresh();
    }

    public function savePricingRound(CatalogEvent $event, array $payload, ?CatalogEventTicketRound $round = null): CatalogEventTicketRound
    {
        $this->assertRoundDoesNotOverlap($event, $payload, $round?->id);

        $record = $round ?: new CatalogEventTicketRound();
        $record->fill([
            'event_id' => $event->id,
            'code' => $payload['code'],
            'label' => $payload['label'],
            'public_label' => $payload['publicLabel'] ?? null,
            'starts_at' => $payload['startsAt'],
            'ends_at' => $payload['endsAt'],
            'standard_price_currency' => strtoupper((string) ($payload['priceCurrency'] ?? 'ZMW')),
            'standard_price_amount' => (float) $payload['standardPriceAmount'],
            'sort_order' => (int) ($payload['sortOrder'] ?? 0),
        ]);
        $record->save();

        return $record->fresh();
    }

    public function archiveEvent(CatalogEvent $event): CatalogEvent
    {
        $event->forceFill(['status' => 'archived', 'is_default' => false])->save();

        return $event->fresh();
    }

    public function restoreEvent(CatalogEvent $event): CatalogEvent
    {
        $event->forceFill(['status' => 'active'])->save();

        return $event->fresh();
    }

    public function archiveTicketType(CatalogEventTicketType $ticketType): CatalogEventTicketType
    {
        $ticketType->forceFill(['status' => 'archived'])->save();

        return $ticketType->fresh();
    }

    public function restoreTicketType(CatalogEventTicketType $ticketType): CatalogEventTicketType
    {
        $ticketType->forceFill(['status' => 'active'])->save();

        return $ticketType->fresh();
    }

    public function archivePricingRound(CatalogEventTicketRound $round): CatalogEventTicketRound
    {
        $round->delete();

        return $round->fresh();
    }

    public function restorePricingRound(CatalogEventTicketRound $round): CatalogEventTicketRound
    {
        $round->restore();

        return $round->fresh();
    }

    public function manualSaleProducts(): array
    {
        return collect($this->catalogService->activeProducts('book'))
            ->map(function (array $product): array {
                return [
                    'id' => $product['id'] ?? null,
                    'slug' => $product['slug'],
                    'title' => $product['title'],
                    'allowedBuyerTypes' => array_map(fn (string $type): string => ucfirst($type), $product['allowed_buyer_types'] ?? []),
                    'formats' => collect($product['formats'] ?? [])->map(function (array $format): array {
                        return [
                            'id' => $format['id'] ?? null,
                            'label' => $format['label'],
                            'price' => $this->currencyService->convertUsdToCurrency((float) ($format['base_price_usd'] ?? 0), $this->currencyService->siteCurrency()),
                            'fulfillment' => $format['fulfillment'] ?? '',
                            'variantType' => $format['type'] ?? '',
                        ];
                    })->values()->all(),
                ];
            })
            ->values()
            ->all();
    }

    public function manualSaleEvents(): array
    {
        return collect($this->catalogService->activeEvents())
            ->map(function (array $event): array {
                $rounds = collect(data_get($event, 'ticket_sales.rounds', []));
                $currentRound = $this->resolveCurrentRound($rounds, (string) ($event['timezone'] ?? 'UTC'));

                return [
                    'id' => $event['id'] ?? null,
                    'slug' => $event['slug'],
                    'title' => $event['title'],
                    'date' => $event['start_date'] ?? null,
                    'dateLabel' => $event['date_label'] ?? '',
                    'timeLabel' => $event['time_label'] ?? '',
                    'venue' => $event['location_label'] ?? '',
                    'ticketTypes' => collect($event['ticket_types'] ?? [])->map(function (array $ticketType) use ($currentRound, $rounds): array {
                        $priceStrategy = $ticketType['price_strategy'] ?? 'fixed';
                        $price = $priceStrategy === 'rounds' && $rounds->isNotEmpty()
                            ? (float) data_get($currentRound, 'standard_price_zmw', 0)
                            : (float) ($ticketType['price_zmw'] ?? 0);

                        return [
                            'id' => $ticketType['catalog_ticket_type_id'] ?? null,
                            'code' => $ticketType['id'],
                            'label' => $ticketType['label'],
                            'price' => $price,
                            'priceStrategy' => $priceStrategy,
                            'currentRoundKey' => data_get($currentRound, 'key'),
                            'currentRoundLabel' => data_get($currentRound, 'public_label'),
                        ];
                    })->values()->all(),
                ];
            })
            ->values()
            ->all();
    }

    private function resolveCurrentRound($rounds, string $timezone): ?array
    {
        if ($rounds->isEmpty()) {
            return null;
        }

        $now = CarbonImmutable::now($timezone);
        $sorted = $rounds->sortBy('starts_at')->values();

        foreach ($sorted as $round) {
            $startsAt = CarbonImmutable::parse((string) $round['starts_at'], $timezone);
            $endsAt = CarbonImmutable::parse((string) $round['ends_at'], $timezone);

            if ($now->betweenIncluded($startsAt, $endsAt)) {
                return $round;
            }
        }

        return $sorted->last();
    }

    private function assertRoundDoesNotOverlap(CatalogEvent $event, array $payload, ?int $ignoreRoundId = null): void
    {
        $startsAt = CarbonImmutable::parse((string) $payload['startsAt']);
        $endsAt = CarbonImmutable::parse((string) $payload['endsAt']);

        if ($endsAt->lessThanOrEqualTo($startsAt)) {
            throw new InvalidArgumentException('Pricing round end time must be after the start time.');
        }

        $overlap = CatalogEventTicketRound::query()
            ->where('event_id', $event->id)
            ->when($ignoreRoundId, fn ($query) => $query->where('id', '!=', $ignoreRoundId))
            ->whereNull('deleted_at')
            ->get()
            ->contains(function (CatalogEventTicketRound $round) use ($startsAt, $endsAt): bool {
                $existingStartsAt = CarbonImmutable::parse((string) $round->starts_at);
                $existingEndsAt = CarbonImmutable::parse((string) $round->ends_at);

                return $startsAt < $existingEndsAt && $endsAt > $existingStartsAt;
            });

        if ($overlap) {
            throw new InvalidArgumentException('Pricing rounds for the same event cannot overlap.');
        }
    }

    private function serializeProductListItem(CatalogProduct $product): array
    {
        return [
            'id' => $product->id,
            'type' => $product->type,
            'slug' => $product->slug,
            'title' => $product->title,
            'summary' => $product->summary,
            'status' => $product->status,
            'variantCount' => (int) ($product->variants_count ?? 0),
            'allowedBuyerTypes' => array_values(array_map('strval', $product->allowed_buyer_types ?? [])),
            'sortOrder' => $product->sort_order,
        ];
    }

    private function serializeProductDetail(CatalogProduct $product): array
    {
        return [
            ...$this->serializeProductListItem($product),
            'subtitle' => $product->subtitle,
            'description' => $product->description,
            'variants' => $product->variants->map(fn (CatalogProductVariant $variant): array => [
                'id' => $variant->id,
                'code' => $variant->code,
                'slug' => $variant->slug,
                'label' => $variant->label,
                'variantType' => $variant->variant_type,
                'status' => $variant->status,
                'priceCurrency' => $variant->price_currency,
                'basePriceAmount' => round((float) $variant->base_price_amount, 2),
                'fulfillmentMode' => $variant->fulfillment_mode,
                'fulfillmentDescription' => $variant->fulfillment_description,
                'sortOrder' => $variant->sort_order,
            ])->all(),
        ];
    }

    private function serializeEventListItem(CatalogEvent $event): array
    {
        return [
            'id' => $event->id,
            'slug' => $event->slug,
            'title' => $event->title,
            'status' => $event->status,
            'isDefault' => (bool) $event->is_default,
            'dateLabel' => $event->date_label,
            'timeLabel' => $event->time_label,
            'venue' => $event->location_label,
            'startDate' => optional($event->start_date)->toDateString(),
            'ticketTypeCount' => (int) ($event->ticket_types_count ?? 0),
            'pricingRoundCount' => (int) ($event->pricing_rounds_count ?? 0),
            'sortOrder' => $event->sort_order,
        ];
    }

    private function serializeEventDetail(CatalogEvent $event): array
    {
        return [
            ...$this->serializeEventListItem($event),
            'summary' => $event->summary,
            'description' => $event->description,
            'timezone' => $event->timezone,
            'startsAt' => optional($event->starts_at)?->toIso8601String(),
            'endsAt' => optional($event->ends_at)?->toIso8601String(),
            'countdownStartsAt' => optional($event->countdown_starts_at)?->toIso8601String(),
            'salesStartAt' => optional($event->sales_start_at)?->toIso8601String(),
            'salesEndAt' => optional($event->sales_end_at)?->toIso8601String(),
            'venueName' => $event->venue_name,
            'venueAddress' => $event->venue_address,
            'locationLabel' => $event->location_label,
            'latitude' => $event->latitude !== null ? (float) $event->latitude : null,
            'longitude' => $event->longitude !== null ? (float) $event->longitude : null,
            'aliases' => array_values(array_map('strval', $event->aliases ?? [])),
            'ticketTypes' => $event->ticketTypes->map(fn (CatalogEventTicketType $ticketType): array => [
                'id' => $ticketType->id,
                'code' => $ticketType->code,
                'label' => $ticketType->label,
                'status' => $ticketType->status,
                'priceStrategy' => $ticketType->price_strategy,
                'fixedPriceCurrency' => $ticketType->fixed_price_currency,
                'fixedPriceAmount' => $ticketType->fixed_price_amount !== null ? round((float) $ticketType->fixed_price_amount, 2) : null,
                'deliveryDescription' => $ticketType->delivery_description,
                'sortOrder' => $ticketType->sort_order,
            ])->all(),
            'pricingRounds' => $event->pricingRounds->map(fn (CatalogEventTicketRound $round): array => [
                'id' => $round->id,
                'code' => $round->code,
                'label' => $round->label,
                'publicLabel' => $round->public_label,
                'startsAt' => optional($round->starts_at)?->toIso8601String(),
                'endsAt' => optional($round->ends_at)?->toIso8601String(),
                'priceCurrency' => $round->standard_price_currency,
                'standardPriceAmount' => round((float) $round->standard_price_amount, 2),
                'sortOrder' => $round->sort_order,
                'status' => $round->deleted_at ? 'archived' : 'active',
            ])->all(),
        ];
    }
}
