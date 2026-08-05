<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Collection extends Model
{
    protected $fillable = [
        'shopify_id',
        'handle',
        'title',
        'description_html',
        'image_url',
        'synced_at',
    ];

    protected function casts(): array
    {
        return [
            'synced_at' => 'datetime',
        ];
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class)
            ->withPivot('position')
            ->orderByPivot('position');
    }

    public function toStorefrontArray(bool $withProducts = false): array
    {
        $data = [
            'id' => $this->id,
            'shopify_id' => $this->shopify_id,
            'handle' => $this->handle,
            'title' => $this->title,
            'description_html' => $this->description_html,
            'image_url' => $this->image_url,
        ];

        if ($withProducts) {
            $data['products'] = $this->products
                ->loadMissing(['variants', 'images'])
                ->map(fn (Product $p) => $p->toStorefrontArray())
                ->values()
                ->all();
        }

        return $data;
    }
}
