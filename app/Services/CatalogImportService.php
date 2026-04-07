<?php

namespace App\Services;

use App\Models\CatalogEvent;
use App\Models\CatalogProduct;
use App\Models\CatalogEventTicketRound;
use App\Models\CatalogEventTicketType;
use App\Models\CatalogProductVariant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CatalogImportService
{
    public function importFromConfig(): array
    {
        if (! Schema::hasTable('catalog_products') || ! Schema::hasTable('catalog_events')) {
            return [
                'products' => 0,
                'variants' => 0,
                'events' => 0,
                'ticketTypes' => 0,
                'pricingRounds' => 0,
            ];
        }

        $catalog = config('mgi_catalog', []);
        $productCount = 0;
        $variantCount = 0;
        $eventCount = 0;
        $ticketTypeCount = 0;
        $roundCount = 0;
        $defaultEventSlug = trim((string) ($catalog['default_event_slug'] ?? ''));

        DB::transaction(function () use (
            $catalog,
            $defaultEventSlug,
            &$productCount,
            &$variantCount,
            &$eventCount,
            &$ticketTypeCount,
            &$roundCount
        ): void {
            foreach (array_values($catalog['books'] ?? []) as $index => $book) {
                $product = CatalogProduct::query()->withTrashed()->updateOrCreate(
                    ['slug' => (string) $book['slug']],
                    [
                        'type' => 'book',
                        'title' => (string) ($book['title'] ?? $book['slug']),
                        'summary' => (string) ($book['title'] ?? ''),
                        'description' => (string) ($book['description'] ?? ''),
                        'status' => 'active',
                        'allowed_buyer_types' => array_values(array_map('strval', $book['allowed_buyer_types'] ?? [])),
                        'sort_order' => $index,
                        'deleted_at' => null,
                    ],
                );
                $productCount++;

                foreach (array_values($book['formats'] ?? []) as $variantIndex => $variant) {
                    CatalogProductVariant::query()->withTrashed()->updateOrCreate(
                        [
                            'product_id' => $product->id,
                            'code' => (string) ($variant['type'] ?? "variant_{$variantIndex}"),
                        ],
                        [
                            'slug' => (string) ($variant['type'] ?? "variant-{$variantIndex}"),
                            'label' => (string) ($variant['label'] ?? $variant['type'] ?? 'Variant'),
                            'variant_type' => (string) ($variant['type'] ?? 'default'),
                            'status' => 'active',
                            'price_currency' => 'USD',
                            'base_price_amount' => (float) ($variant['base_price_usd'] ?? 0),
                            'fulfillment_mode' => (string) ($variant['type'] ?? 'default'),
                            'fulfillment_description' => (string) ($variant['fulfillment'] ?? ''),
                            'sort_order' => $variantIndex,
                            'deleted_at' => null,
                        ],
                    );
                    $variantCount++;
                }
            }

            foreach (array_values($catalog['events'] ?? []) as $index => $eventConfig) {
                $event = CatalogEvent::query()->withTrashed()->updateOrCreate(
                    ['slug' => (string) $eventConfig['slug']],
                    [
                        'title' => (string) ($eventConfig['title'] ?? $eventConfig['slug']),
                        'summary' => (string) ($eventConfig['title'] ?? ''),
                        'description' => (string) ($eventConfig['description'] ?? ''),
                        'status' => (string) ($eventConfig['status'] ?? 'draft'),
                        'is_default' => (string) ($eventConfig['slug'] ?? '') === $defaultEventSlug,
                        'timezone' => (string) ($eventConfig['timezone'] ?? 'UTC'),
                        'start_date' => $eventConfig['start_date'] ?? null,
                        'starts_at' => $eventConfig['starts_at'] ?? null,
                        'ends_at' => $eventConfig['ends_at'] ?? null,
                        'countdown_starts_at' => $eventConfig['countdown_starts_at'] ?? null,
                        'date_label' => $eventConfig['date_label'] ?? null,
                        'time_label' => $eventConfig['time_label'] ?? null,
                        'venue_name' => $eventConfig['venue_name'] ?? ($eventConfig['location_label'] ?? null),
                        'venue_address' => $eventConfig['venue_address'] ?? ($eventConfig['location_label'] ?? null),
                        'location_label' => $eventConfig['location_label'] ?? null,
                        'latitude' => $eventConfig['latitude'] ?? null,
                        'longitude' => $eventConfig['longitude'] ?? null,
                        'sales_start_at' => data_get($eventConfig, 'ticket_sales.sales_start_at'),
                        'sales_end_at' => data_get($eventConfig, 'ticket_sales.sales_end_at'),
                        'aliases' => array_values(array_map('strval', $eventConfig['aliases'] ?? [])),
                        'sort_order' => $index,
                        'deleted_at' => null,
                    ],
                );
                $eventCount++;

                foreach (array_values($eventConfig['ticket_types'] ?? []) as $typeIndex => $ticketType) {
                    CatalogEventTicketType::query()->withTrashed()->updateOrCreate(
                        [
                            'event_id' => $event->id,
                            'code' => (string) ($ticketType['id'] ?? "ticket_type_{$typeIndex}"),
                        ],
                        [
                            'label' => (string) ($ticketType['label'] ?? $ticketType['id'] ?? 'Ticket'),
                            'status' => 'active',
                            'price_strategy' => (string) ($ticketType['price_strategy'] ?? 'fixed'),
                            'fixed_price_currency' => 'ZMW',
                            'fixed_price_amount' => array_key_exists('price_zmw', $ticketType) ? (float) $ticketType['price_zmw'] : null,
                            'delivery_description' => (string) ($ticketType['delivery'] ?? ''),
                            'sort_order' => $typeIndex,
                            'deleted_at' => null,
                        ],
                    );
                    $ticketTypeCount++;
                }

                foreach (array_values(data_get($eventConfig, 'ticket_sales.rounds', [])) as $roundIndex => $round) {
                    CatalogEventTicketRound::query()->withTrashed()->updateOrCreate(
                        [
                            'event_id' => $event->id,
                            'code' => (string) ($round['key'] ?? "round_{$roundIndex}"),
                        ],
                        [
                            'label' => (string) ($round['label'] ?? $round['key'] ?? 'Round'),
                            'public_label' => (string) ($round['public_label'] ?? $round['label'] ?? ''),
                            'starts_at' => $round['starts_at'],
                            'ends_at' => $round['ends_at'],
                            'standard_price_currency' => 'ZMW',
                            'standard_price_amount' => (float) ($round['standard_price_zmw'] ?? 0),
                            'sort_order' => $roundIndex,
                            'deleted_at' => null,
                        ],
                    );
                    $roundCount++;
                }
            }
        });

        return [
            'products' => $productCount,
            'variants' => $variantCount,
            'events' => $eventCount,
            'ticketTypes' => $ticketTypeCount,
            'pricingRounds' => $roundCount,
        ];
    }
}
