<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CatalogEvent extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'slug',
        'title',
        'summary',
        'description',
        'status',
        'is_default',
        'timezone',
        'start_date',
        'starts_at',
        'ends_at',
        'countdown_starts_at',
        'date_label',
        'time_label',
        'venue_name',
        'venue_address',
        'location_label',
        'latitude',
        'longitude',
        'sales_start_at',
        'sales_end_at',
        'aliases',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'start_date' => 'date',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'countdown_starts_at' => 'datetime',
            'sales_start_at' => 'datetime',
            'sales_end_at' => 'datetime',
            'aliases' => 'array',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    public function ticketTypes(): HasMany
    {
        return $this->hasMany(CatalogEventTicketType::class, 'event_id')->orderBy('sort_order')->orderBy('id');
    }

    public function pricingRounds(): HasMany
    {
        return $this->hasMany(CatalogEventTicketRound::class, 'event_id')->orderBy('sort_order')->orderBy('id');
    }
}
