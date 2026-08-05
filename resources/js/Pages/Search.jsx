import { Head, router } from '@inertiajs/react';
import { useState } from 'react';
import StorefrontLayout from '../Layouts/StorefrontLayout';
import ProductCard from '../Components/ProductCard';

export default function Search({ q, products }) {
    const [value, setValue] = useState(q || '');

    return (
        <StorefrontLayout>
            <Head title={q ? `Search: ${q}` : 'Search'} />

            <section className="mx-auto max-w-6xl px-6 py-16">
                <h1 className="font-serif text-4xl animate-rise">Search</h1>
                <form
                    className="mt-8"
                    onSubmit={(e) => {
                        e.preventDefault();
                        router.get('/search', { q: value }, { preserveState: true });
                    }}
                >
                    <input
                        value={value}
                        onChange={(e) => setValue(e.target.value)}
                        placeholder="Linen, lamp, vessel…"
                        className="w-full max-w-xl rounded-full border border-[var(--color-ink)]/15 bg-white/60 px-5 py-3 outline-none focus:border-[var(--color-moss)]"
                    />
                </form>

                <div className="mt-12 grid gap-8 sm:grid-cols-2 lg:grid-cols-4">
                    {(products || []).map((product) => (
                        <ProductCard key={product.id} product={product} />
                    ))}
                </div>

                {(products || []).length === 0 && (
                    <p className="mt-8 text-sm text-[var(--color-ink)]/60">
                        {q ? `No matches for “${q}”.` : 'Type to search the local product cache.'}
                    </p>
                )}
            </section>
        </StorefrontLayout>
    );
}
