<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CatalogProduct extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'type',
        'slug',
        'title',
        'subtitle',
        'summary',
        'description',
        'status',
        'allowed_buyer_types',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'allowed_buyer_types' => 'array',
        ];
    }

    public function variants(): HasMany
    {
        return $this->hasMany(CatalogProductVariant::class, 'product_id')->orderBy('sort_order')->orderBy('id');
    }
}
