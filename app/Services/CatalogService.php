<?php

namespace App\Services;

use App\Models\CatalogEvent;
use App\Models\CatalogProduct;
use Carbon\CarbonInterface;
use Carbon\CarbonImmutable;
use App\Models\CatalogEventTicketRound;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

class CatalogService
{
    public function __construct(
        private readonly AppSettingsService $appSettingsService,
    ) {
    }

    public function buyerTypes(): array
    {
        return $this->appSettingsService->buyerTypes();
    }

    public function findBook(string $slug): ?array
    {
        if ($this->catalogTablesReady()) {
            $product = CatalogProduct::query()
                ->with(['variants' => fn ($query) => $query->where('status', '!=', 'archived')])
                ->where('type', 'book')
                ->where('slug', $slug)
                ->where('status', '!=', 'archived')
                ->first();

            if ($product) {
                return $this->serializeProduct($product);
            }
        }

        return config("mgi_catalog.books.{$slug}");
    }

    public function findBookFormat(string $slug, string $formatType): ?array
    {
        if ($this->catalogTablesReady()) {
            $product = CatalogProduct::query()
                ->with(['variants' => fn ($query) => $query->where('status', '!=', 'archived')])
                ->where('type', 'book')
                ->where('slug', $slug)
                ->where('status', '!=', 'archived')
                ->first();

            if ($product) {
                $variant = $product->variants->first(function ($candidate) use ($formatType): bool {
                    return $candidate->variant_type === $formatType || $candidate->code === $formatType || $candidate->slug === $formatType;
                });

                return $variant ? $this->serializeProductVariant($variant) : null;
            }
        }

        return config("mgi_catalog.books.{$slug}.formats.{$formatType}");
    }

    public function findEvent(string $slug): ?array
    {
        if ($this->catalogTablesReady()) {
            $event = $this->databaseEventQuery()->get()->first(function (CatalogEvent $candidate) use ($slug): bool {
                if ($candidate->slug === $slug) {
                    return true;
                }

                return in_array($slug, array_map('strval', $candidate->aliases ?? []), true);
            });

            if ($event) {
                return $this->serializeEvent($event);
            }
        }

        $eventKey = $this->resolveConfigEventKey($slug);

        return $eventKey ? config("mgi_catalog.events.{$eventKey}") : null;
    }

    public function findEventTicketType(string $slug, string $ticketTypeId): ?array
    {
        $event = $this->findEvent($slug);

        if (! $event) {
            return null;
        }

        foreach (($event['ticket_types'] ?? []) as $ticketType) {
            if (($ticketType['id'] ?? null) === $ticketTypeId) {
                return $ticketType;
            }
        }

        return null;
    }

    public function defaultEventSlug(): ?string
    {
        if ($this->catalogTablesReady()) {
            $event = CatalogEvent::query()
                ->where('status', '!=', 'archived')
                ->orderByDesc('is_default')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->first();

            if ($event) {
                return $event->slug;
            }
        }

        $configured = trim((string) config('mgi_catalog.default_event_slug', ''));

        if ($configured !== '') {
            return $configured;
        }

        $events = config('mgi_catalog.events', []);

        return $events === [] ? null : (string) array_key_first($events);
    }

    public function requireBookFormat(string $slug, string $formatType): array
    {
        $book = $this->findBook($slug);
        $format = $this->findBookFormat($slug, $formatType);

        if (! $book || ! $format) {
            throw new InvalidArgumentException('The selected book or format is not available.');
        }

        return [$book, $format];
    }

    public function assertBookFormatAvailableForCurrency(string $currency, string $formatType): void
    {
        if (strtoupper($currency) === 'ZMW' && $formatType === 'digital') {
            throw new InvalidArgumentException('Digital book orders are not available for Zambia checkout.');
        }
    }

    public function requireEventTicketType(string $slug, string $ticketTypeId): array
    {
        $event = $this->findEvent($slug);
        $ticketType = $this->findEventTicketType($slug, $ticketTypeId);

        if (! $event || ! $ticketType) {
            throw new InvalidArgumentException('The selected event or ticket type is not available.');
        }

        return [$event, $ticketType];
    }

    public function resolveEventTicketOffer(
        string $slug,
        string $ticketTypeId,
        string $currency,
        ?CarbonImmutable $moment = null,
    ): array {
        [$event, $ticketType] = $this->requireEventTicketType($slug, $ticketTypeId);
        $salesConfig = $event['ticket_sales'] ?? [];
        $saleCurrency = strtoupper((string) ($salesConfig['currency'] ?? 'ZMW'));

        if (strtoupper($currency) !== $saleCurrency) {
            throw new InvalidArgumentException('Event tickets are only available in Zambian Kwacha.');
        }

        $priceStrategy = (string) ($ticketType['price_strategy'] ?? 'fixed');
        $hasPricingRounds = array_values($salesConfig['rounds'] ?? []) !== [];
        $round = null;

        if ($hasPricingRounds) {
            $round = $this->resolveActiveEventTicketRound($event, $moment);
        }

        $resolvedPrice = $priceStrategy === 'rounds' && $hasPricingRounds
            ? (float) data_get($round, 'standard_price_zmw', 0)
            : (float) ($ticketType['price_zmw'] ?? 0);

        if ($resolvedPrice <= 0) {
            throw new InvalidArgumentException('The selected ticket price is not available right now.');
        }

        return [
            $event,
            [
                ...$ticketType,
                'price_currency' => $saleCurrency,
                'resolved_price' => round($resolvedPrice, 2),
                'pricing_round_id' => data_get($round, 'id'),
                'pricing_round_key' => (string) data_get($round, 'key'),
                'pricing_round_label' => (string) data_get($round, 'label'),
                'pricing_round_public_label' => (string) data_get($round, 'public_label', data_get($round, 'label')),
            ],
            $round,
        ];
    }

    public function assertPaymentMethodAllowed(
        string $purchaseType,
        string $currency,
        string $paymentMethod,
        ?string $formatType = null
    ): void {
        $allowedMethods = $this->allowedPaymentMethods($purchaseType, $currency, $formatType);

        if (! in_array($paymentMethod, $allowedMethods, true)) {
            throw new InvalidArgumentException('That payment method is not allowed for this purchase.');
        }
    }

    public function allowedPaymentMethods(string $purchaseType, string $currency, ?string $formatType = null): array
    {
        $isZambian = strtoupper($currency) === 'ZMW';

        return match ($purchaseType) {
            'book-order' => $this->bookPaymentMethods($isZambian, $formatType),
            'event-ticket' => $isZambian ? ['mobile-money', 'card'] : ['card'],
            default => [],
        };
    }

    private function bookPaymentMethods(bool $isZambian, ?string $formatType): array
    {
        if (! $isZambian) {
            return ['card'];
        }

        if ($formatType === 'digital') {
            return [];
        }

        if ($formatType === 'hardcopy') {
            return ['mobile-money', 'card', 'cash-on-delivery'];
        }

        return [];
    }

    private function resolveActiveEventTicketRound(array $event, ?CarbonImmutable $moment = null): array
    {
        $salesConfig = $event['ticket_sales'] ?? [];
        $timezone = (string) ($salesConfig['timezone'] ?? ($event['timezone'] ?? 'Africa/Lusaka'));
        $rounds = array_values($salesConfig['rounds'] ?? []);

        if ($rounds === []) {
            throw new InvalidArgumentException('Ticket sales are not configured for this event.');
        }

        $current = ($moment ?: CarbonImmutable::now($timezone))->setTimezone($timezone);
        $firstStart = $this->parseEventTime((string) data_get($rounds, '0.starts_at'), $timezone);
        $lastEnd = $this->parseEventTime((string) data_get($rounds, (count($rounds) - 1).'.ends_at'), $timezone);

        if ($firstStart && $current->lt($firstStart)) {
            throw new InvalidArgumentException('Ticket sales open on '.$firstStart->format('F j, Y').'.');
        }

        foreach ($rounds as $round) {
            $startsAt = $this->parseEventTime((string) data_get($round, 'starts_at'), $timezone);
            $endsAt = $this->parseEventTime((string) data_get($round, 'ends_at'), $timezone);

            if (! $startsAt || ! $endsAt) {
                continue;
            }

            if ($current->betweenIncluded($startsAt, $endsAt)) {
                return $round;
            }
        }

        if ($lastEnd && $current->gt($lastEnd)) {
            throw new InvalidArgumentException('Ticket sales for this event have closed.');
        }

        throw new InvalidArgumentException('Ticket pricing is not configured correctly for this event.');
    }

    private function parseEventTime(string $value, string $timezone): ?CarbonImmutable
    {
        if (trim($value) === '') {
            return null;
        }

        return CarbonImmutable::parse($value, $timezone);
    }

    public function activeProducts(string $type = 'book'): array
    {
        if ($this->catalogTablesReady()) {
            return $this->databaseProductQuery()
                ->where('type', $type)
                ->get()
                ->map(fn (CatalogProduct $product): array => $this->serializeProduct($product))
                ->all();
        }

        return collect(config("mgi_catalog.{$type}s", []))
            ->values()
            ->all();
    }

    public function activeEvents(): array
    {
        if ($this->catalogTablesReady()) {
            return $this->databaseEventQuery()
                ->get()
                ->map(fn (CatalogEvent $event): array => $this->serializeEvent($event))
                ->all();
        }

        return collect(config('mgi_catalog.events', []))->values()->all();
    }

    private function catalogTablesReady(): bool
    {
        static $ready = null;

        if ($ready !== null) {
            return $ready;
        }

        $ready = Schema::hasTable('catalog_products')
            && Schema::hasTable('catalog_product_variants')
            && Schema::hasTable('catalog_events')
            && Schema::hasTable('catalog_event_ticket_types')
            && Schema::hasTable('catalog_event_ticket_rounds');

        return $ready;
    }

    private function databaseProductQuery()
    {
        return CatalogProduct::query()
            ->where('status', '!=', 'archived')
            ->with(['variants' => fn ($query) => $query->where('status', '!=', 'archived')->orderBy('sort_order')->orderBy('id')])
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    private function databaseEventQuery()
    {
        return CatalogEvent::query()
            ->where('status', '!=', 'archived')
            ->with([
                'ticketTypes' => fn ($query) => $query->where('status', '!=', 'archived')->orderBy('sort_order')->orderBy('id'),
                'pricingRounds' => fn ($query) => $query->whereRaw('1 = 1')->orderBy('sort_order')->orderBy('id'),
            ])
            ->orderByDesc('is_default')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    private function serializeProduct(CatalogProduct $product): array
    {
        return [
            'id' => $product->id,
            'type' => $product->type,
            'slug' => $product->slug,
            'title' => $product->title,
            'subtitle' => $product->subtitle,
            'summary' => $product->summary,
            'description' => $product->description,
            'status' => $product->status,
            'allowed_buyer_types' => array_values(array_map('strval', $product->allowed_buyer_types ?? [])),
            'formats' => $product->variants->map(fn ($variant): array => $this->serializeProductVariant($variant))->all(),
        ];
    }

    private function serializeProductVariant($variant): array
    {
        return [
            'id' => $variant->id,
            'product_id' => $variant->product_id,
            'code' => $variant->code,
            'slug' => $variant->slug,
            'type' => $variant->variant_type,
            'label' => $variant->label,
            'status' => $variant->status,
            'base_price_usd' => round((float) $variant->base_price_amount, 2),
            'price_currency' => $variant->price_currency,
            'fulfillment' => $variant->fulfillment_description,
            'fulfillment_mode' => $variant->fulfillment_mode,
        ];
    }

    private function serializeEvent(CatalogEvent $event): array
    {
        $rounds = $event->pricingRounds
            ->filter(fn (CatalogEventTicketRound $round): bool => $round->deleted_at === null)
            ->values();

        return [
            'id' => $event->id,
            'slug' => $event->slug,
            'aliases' => array_values(array_map('strval', $event->aliases ?? [])),
            'title' => $event->title,
            'summary' => $event->summary,
            'description' => $event->description,
            'status' => $event->status,
            'is_default' => (bool) $event->is_default,
            'start_date' => optional($event->start_date)->toDateString(),
            'starts_at' => $this->serializeDateTime($event->starts_at),
            'ends_at' => $this->serializeDateTime($event->ends_at),
            'countdown_starts_at' => $this->serializeDateTime($event->countdown_starts_at),
            'timezone' => $event->timezone,
            'date_label' => $event->date_label,
            'time_label' => $event->time_label,
            'location_label' => $event->location_label,
            'venue_name' => $event->venue_name,
            'venue_address' => $event->venue_address,
            'latitude' => $event->latitude !== null ? (float) $event->latitude : null,
            'longitude' => $event->longitude !== null ? (float) $event->longitude : null,
            'ticket_sales' => [
                'currency' => $rounds->first()?->standard_price_currency ?? 'ZMW',
                'timezone' => $event->timezone,
                'sales_start_at' => $this->serializeDateTime($event->sales_start_at),
                'sales_end_at' => $this->serializeDateTime($event->sales_end_at),
                'rounds' => $rounds->map(fn (CatalogEventTicketRound $round): array => [
                    'id' => $round->id,
                    'key' => $round->code,
                    'label' => $round->label,
                    'public_label' => $round->public_label ?: $round->label,
                    'starts_at' => $this->serializeDateTime($round->starts_at),
                    'ends_at' => $this->serializeDateTime($round->ends_at),
                    'standard_price_zmw' => round((float) $round->standard_price_amount, 2),
                ])->all(),
            ],
            'ticket_types' => $event->ticketTypes->map(function ($ticketType): array {
                return [
                    'id' => $ticketType->code,
                    'catalog_ticket_type_id' => $ticketType->id,
                    'label' => $ticketType->label,
                    'status' => $ticketType->status,
                    'price_strategy' => $ticketType->price_strategy,
                    'price_zmw' => $ticketType->fixed_price_amount !== null ? round((float) $ticketType->fixed_price_amount, 2) : null,
                    'delivery' => $ticketType->delivery_description,
                ];
            })->all(),
        ];
    }

    private function serializeDateTime(CarbonInterface|string|null $value): ?string
    {
        if ($value instanceof CarbonInterface) {
            return $value->toIso8601String();
        }

        if (is_string($value) && trim($value) !== '') {
            return CarbonImmutable::parse($value)->toIso8601String();
        }

        return null;
    }

    private function resolveConfigEventKey(string $slug): ?string
    {
        $events = config('mgi_catalog.events', []);
        if (array_key_exists($slug, $events)) {
            return $slug;
        }

        foreach ($events as $eventKey => $event) {
            $aliases = array_map('strval', $event['aliases'] ?? []);

            if (in_array($slug, $aliases, true)) {
                return (string) $eventKey;
            }
        }

        return null;
    }
}
