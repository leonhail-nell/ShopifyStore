<?php

namespace Database\Seeders;

use App\Models\Collection;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use Illuminate\Database\Seeder;

class DemoCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            [
                'shopify_id' => '9001',
                'handle' => 'linen-throw',
                'title' => 'Linen Throw',
                'description_html' => '<p>A soft stonewashed linen throw for quiet evenings.</p>',
                'price' => 68,
                'image' => 'https://images.unsplash.com/photo-1616486338812-3dadae4b4ace?w=1200&q=80',
            ],
            [
                'shopify_id' => '9002',
                'handle' => 'clay-vessel',
                'title' => 'Clay Vessel',
                'description_html' => '<p>Hand-formed vessel with a matte mineral glaze.</p>',
                'price' => 42,
                'image' => 'https://images.unsplash.com/photo-1578749556568-bc2c40e4049d?w=1200&q=80',
            ],
            [
                'shopify_id' => '9003',
                'handle' => 'oak-tray',
                'title' => 'Oak Tray',
                'description_html' => '<p>Solid oak tray with softly rounded corners.</p>',
                'price' => 54,
                'image' => 'https://images.unsplash.com/photo-1615800098779-1bec07dfd0a0?w=1200&q=80',
            ],
        ];

        $created = [];

        foreach ($products as $index => $data) {
            $product = Product::query()->updateOrCreate(
                ['shopify_id' => $data['shopify_id']],
                [
                    'handle' => $data['handle'],
                    'title' => $data['title'],
                    'description_html' => $data['description_html'],
                    'status' => 'active',
                    'featured_image_url' => $data['image'],
                    'synced_at' => now(),
                ]
            );

            ProductVariant::query()->updateOrCreate(
                ['shopify_id' => '9'.($index + 1).'01'],
                [
                    'product_id' => $product->id,
                    'title' => 'Default Title',
                    'sku' => strtoupper($data['handle']),
                    'price' => $data['price'],
                    'inventory_quantity' => 12,
                    'options' => ['Title' => 'Default Title'],
                    'position' => 0,
                ]
            );

            ProductImage::query()->where('product_id', $product->id)->delete();
            ProductImage::query()->create([
                'product_id' => $product->id,
                'url' => $data['image'],
                'alt' => $data['title'],
                'position' => 0,
            ]);

            $created[] = $product->id;
        }

        $collection = Collection::query()->updateOrCreate(
            ['shopify_id' => '9100'],
            [
                'handle' => 'everyday',
                'title' => 'Everyday',
                'description_html' => '<p>Pieces for rooms that breathe.</p>',
                'image_url' => $products[0]['image'],
                'synced_at' => now(),
            ]
        );

        $sync = [];
        foreach ($created as $position => $productId) {
            $sync[$productId] = ['position' => $position];
        }
        $collection->products()->sync($sync);
    }
}
