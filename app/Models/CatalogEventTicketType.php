<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CatalogEventTicketType extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'event_id',
        'code',
        'label',
        'status',
        'price_strategy',
        'fixed_price_currency',
        'fixed_price_amount',
        'delivery_description',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'fixed_price_amount' => 'decimal:2',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(CatalogEvent::class, 'event_id');
    }
}
