<div class="space-y-10">
    @if ($message)
        <div class="rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ $message }}
        </div>
    @endif

    <section class="grid gap-4 md:grid-cols-3">
        <div class="rounded-xl border border-stone-200 bg-white p-5">
            <p class="text-xs uppercase tracking-[0.18em] text-stone-500">Store</p>
            <p class="mt-2 font-medium">{{ $storeDomain ?: 'Not configured' }}</p>
            <p class="mt-1 text-sm {{ $configured ? 'text-emerald-700' : 'text-amber-700' }}">
                {{ $configured ? 'Credentials present' : 'Missing Shopify env vars' }}
            </p>
        </div>
        <div class="rounded-xl border border-stone-200 bg-white p-5">
            <p class="text-xs uppercase tracking-[0.18em] text-stone-500">Cached products</p>
            <p class="mt-2 text-3xl font-semibold">{{ $productCount }}</p>
        </div>
        <div class="rounded-xl border border-stone-200 bg-white p-5">
            <p class="text-xs uppercase tracking-[0.18em] text-stone-500">Last full sync</p>
            <p class="mt-2 font-medium">{{ $lastSync?->status ?? 'Never' }}</p>
            <p class="mt-1 text-sm text-stone-500">
                {{ $lastSync?->finished_at?->diffForHumans() ?? $lastSync?->created_at?->diffForHumans() ?? '—' }}
            </p>
        </div>
    </section>

    <section class="flex items-center gap-4">
        <button
            wire:click="syncNow"
            wire:loading.attr="disabled"
            class="rounded-md bg-stone-900 px-5 py-2.5 text-sm font-medium text-white transition hover:bg-stone-700 disabled:opacity-60"
        >
            <span wire:loading.remove wire:target="syncNow">Sync now</span>
            <span wire:loading wire:target="syncNow">Queueing…</span>
        </button>
        <p class="text-sm text-stone-500">Runs <code class="text-xs">shopify:sync-catalog</code> via queue.</p>
    </section>

    <section class="grid gap-8 lg:grid-cols-2">
        <div>
            <h2 class="mb-3 font-serif text-xl">Recent sync / webhook logs</h2>
            <div class="overflow-hidden rounded-xl border border-stone-200 bg-white">
                <table class="w-full text-left text-sm">
                    <thead class="bg-stone-50 text-xs uppercase tracking-wide text-stone-500">
                        <tr>
                            <th class="px-4 py-3">Type</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">When</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentLogs as $log)
                            <tr class="border-t border-stone-100" wire:key="log-{{ $log->id }}">
                                <td class="px-4 py-3">
                                    <div>{{ $log->type }}</div>
                                    @if ($log->error)
                                        <div class="mt-1 text-xs text-red-600">{{ \Illuminate\Support\Str::limit($log->error, 80) }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3">{{ $log->status }}</td>
                                <td class="px-4 py-3 text-stone-500">{{ $log->created_at?->diffForHumans() }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-4 py-6 text-stone-500">No logs yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div>
            <h2 class="mb-3 font-serif text-xl">Product cache</h2>
            <div class="overflow-hidden rounded-xl border border-stone-200 bg-white">
                <table class="w-full text-left text-sm">
                    <thead class="bg-stone-50 text-xs uppercase tracking-wide text-stone-500">
                        <tr>
                            <th class="px-4 py-3">Title</th>
                            <th class="px-4 py-3">Handle</th>
                            <th class="px-4 py-3">Variants</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($products as $product)
                            <tr class="border-t border-stone-100" wire:key="product-{{ $product->id }}">
                                <td class="px-4 py-3">{{ $product->title }}</td>
                                <td class="px-4 py-3 text-stone-500">{{ $product->handle }}</td>
                                <td class="px-4 py-3">{{ $product->variants->count() }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-4 py-6 text-stone-500">No products synced yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">
                {{ $products->links() }}
            </div>
        </div>
    </section>
</div>
