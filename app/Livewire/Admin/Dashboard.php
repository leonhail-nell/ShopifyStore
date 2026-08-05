<?php

namespace App\Livewire\Admin;

use App\Jobs\SyncCatalogJob;
use App\Models\Product;
use App\Models\SyncLog;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
class Dashboard extends Component
{
    use WithPagination;

    public string $message = '';

    public function syncNow(): void
    {
        $log = SyncLog::query()->create([
            'type' => 'catalog_full',
            'status' => 'pending',
        ]);

        SyncCatalogJob::dispatch($log->id);

        $this->message = 'Catalog sync queued.';
    }

    public function render()
    {
        $lastSync = SyncLog::query()
            ->where('type', 'catalog_full')
            ->latest()
            ->first();

        $recentLogs = SyncLog::query()
            ->latest()
            ->limit(20)
            ->get();

        $products = Product::query()
            ->with('variants')
            ->orderBy('title')
            ->paginate(12);

        return view('livewire.admin.dashboard', [
            'storeDomain' => config('shopify.store_domain'),
            'configured' => filled(config('shopify.store_domain'))
                && filled(config('shopify.admin_token'))
                && filled(config('shopify.storefront_token')),
            'lastSync' => $lastSync,
            'recentLogs' => $recentLogs,
            'products' => $products,
            'productCount' => Product::query()->count(),
        ]);
    }
}
