<?php

namespace App\Http\Controllers;

use App\Models\Collection;
use App\Models\Product;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StorefrontController extends Controller
{
    public function home(): Response
    {
        $collections = Collection::query()
            ->with(['products' => fn ($q) => $q->where('status', 'active')->with(['variants', 'images'])->limit(8)])
            ->orderBy('title')
            ->limit(6)
            ->get()
            ->map(fn (Collection $c) => $c->toStorefrontArray(withProducts: true));

        $featured = Product::query()
            ->where('status', 'active')
            ->with(['variants', 'images'])
            ->latest('synced_at')
            ->limit(8)
            ->get()
            ->map(fn (Product $p) => $p->toStorefrontArray());

        return Inertia::render('Home', [
            'collections' => $collections,
            'featured' => $featured,
            'brand' => [
                'name' => config('app.name', 'Aether'),
                'tagline' => 'Objects made for everyday ritual.',
            ],
        ]);
    }

    public function collection(string $handle): Response
    {
        $collection = Collection::query()
            ->where('handle', $handle)
            ->with(['products' => fn ($q) => $q->where('status', 'active')->with(['variants', 'images'])])
            ->firstOrFail();

        return Inertia::render('Collection', [
            'collection' => $collection->toStorefrontArray(withProducts: true),
        ]);
    }

    public function product(string $handle): Response
    {
        $product = Product::query()
            ->where('handle', $handle)
            ->where('status', 'active')
            ->with(['variants', 'images'])
            ->firstOrFail();

        return Inertia::render('Product', [
            'product' => $product->toStorefrontArray(),
        ]);
    }

    public function search(Request $request): Response
    {
        $q = trim((string) $request->query('q', ''));

        $products = Product::query()
            ->where('status', 'active')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($inner) use ($q) {
                    $inner->where('title', 'like', "%{$q}%")
                        ->orWhere('handle', 'like', "%{$q}%");
                });
            })
            ->with(['variants', 'images'])
            ->orderBy('title')
            ->limit(48)
            ->get()
            ->map(fn (Product $p) => $p->toStorefrontArray());

        return Inertia::render('Search', [
            'q' => $q,
            'products' => $products,
        ]);
    }

    public function cart(): Response
    {
        return Inertia::render('Cart');
    }
}
