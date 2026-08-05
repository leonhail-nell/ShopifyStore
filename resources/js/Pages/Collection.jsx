import { Head } from '@inertiajs/react';
import StorefrontLayout from '../Layouts/StorefrontLayout';
import ProductCard from '../Components/ProductCard';

export default function Collection({ collection }) {
    return (
        <StorefrontLayout>
            <Head title={collection.title} />

            <section className="mx-auto max-w-6xl px-6 py-16">
                <p className="text-xs uppercase tracking-[0.22em] text-[var(--color-ink)]/50">Collection</p>
                <h1 className="mt-3 font-serif text-4xl md:text-5xl animate-rise">{collection.title}</h1>
                {collection.description_html && (
                    <div
                        className="prose prose-stone mt-4 max-w-2xl text-[var(--color-ink)]/70"
                        dangerouslySetInnerHTML={{ __html: collection.description_html }}
                    />
                )}

                <div className="mt-12 grid gap-8 sm:grid-cols-2 lg:grid-cols-3">
                    {(collection.products || []).map((product) => (
                        <ProductCard key={product.id} product={product} />
                    ))}
                </div>
            </section>
        </StorefrontLayout>
    );
}
