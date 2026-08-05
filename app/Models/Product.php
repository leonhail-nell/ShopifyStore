<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'shopify_id',
        'handle',
        'title',
        'description_html',
        'status',
        'featured_image_url',
        'synced_at',
    ];

    protected function casts(): array
    {
        return [
            'synced_at' => 'datetime',
        ];
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('position');
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('position');
    }

    public function collections(): BelongsToMany
    {
        return $this->belongsToMany(Collection::class)->withPivot('position');
    }

    public function minPrice(): ?string
    {
        $price = $this->variants->min('price');

        return $price !== null ? number_format((float) $price, 2, '.', '') : null;
    }

    public function toStorefrontArray(): array
    {
        return [
            'id' => $this->id,
            'shopify_id' => $this->shopify_id,
            'handle' => $this->handle,
            'title' => $this->title,
            'description_html' => $this->description_html,
            'status' => $this->status,
            'featured_image_url' => $this->featured_image_url,
            'price_from' => $this->minPrice(),
            'variants' => $this->variants->map(fn (ProductVariant $v) => [
                'id' => $v->id,
                'shopify_id' => $v->shopify_id,
                'shopify_gid' => "gid://shopify/ProductVariant/{$v->shopify_id}",
                'title' => $v->title,
                'sku' => $v->sku,
                'price' => (string) $v->price,
                'compare_at_price' => $v->compare_at_price !== null ? (string) $v->compare_at_price : null,
                'inventory_quantity' => $v->inventory_quantity,
                'options' => $v->options ?? [],
            ])->values()->all(),
            'images' => $this->images->map(fn (ProductImage $img) => [
                'url' => $img->url,
                'alt' => $img->alt,
            ])->values()->all(),
        ];
    }
}
