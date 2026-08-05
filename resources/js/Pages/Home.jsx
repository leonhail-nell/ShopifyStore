import { Head, Link } from '@inertiajs/react';
import StorefrontLayout from '../Layouts/StorefrontLayout';
import ProductCard from '../Components/ProductCard';

export default function Home({ brand, collections, featured }) {
    const firstCollection = collections?.[0];

    return (
        <StorefrontLayout>
            <Head title="Home" />

            <section className="relative min-h-[92vh] overflow-hidden">
                <div
                    className="absolute inset-0 bg-cover bg-center"
                    style={{
                        backgroundImage: firstCollection?.image_url
                            ? `url(${firstCollection.image_url})`
                            : featured?.[0]?.featured_image_url
                              ? `url(${featured[0].featured_image_url})`
                              : 'linear-gradient(135deg, #3f5a45 0%, #1c1914 55%, #b86a45 100%)',
                    }}
                />
                <div className="absolute inset-0 bg-gradient-to-t from-[var(--color-ink)]/75 via-[var(--color-ink)]/35 to-transparent" />

                <div className="relative mx-auto flex min-h-[92vh] max-w-6xl flex-col justify-end px-6 pb-20 pt-32">
                    <p className="animate-fade font-serif text-5xl tracking-[0.12em] text-white md:text-7xl">
                        {brand?.name || 'Aether'}
                    </p>
                    <h1 className="mt-5 max-w-xl animate-rise font-serif text-3xl leading-tight text-white/95 md:text-4xl">
                        Quiet goods for rooms that breathe.
                    </h1>
                    <p className="mt-4 max-w-md animate-rise text-base text-white/80 [animation-delay:120ms]">
                        {brand?.tagline || 'Objects made for everyday ritual.'}
                    </p>
                    <div className="mt-8 animate-rise [animation-delay:200ms]">
                        <Link
                            href={firstCollection ? `/collections/${firstCollection.handle}` : '/search'}
                            className="inline-flex rounded-full bg-white px-6 py-3 text-sm font-medium text-[var(--color-ink)] transition hover:bg-[var(--color-sand)]"
                        >
                            Explore the collection
                        </Link>
                    </div>
                </div>
            </section>

            <section className="mx-auto max-w-6xl px-6 py-20">
                <div className="mb-10 flex items-end justify-between gap-4">
                    <div>
                        <p className="text-xs uppercase tracking-[0.22em] text-[var(--color-ink)]/50">New arrivals</p>
                        <h2 className="mt-2 font-serif text-3xl">From the atelier</h2>
                    </div>
                    <Link href="/search" className="text-sm underline-offset-4 hover:underline">
                        View all
                    </Link>
                </div>
                <div className="grid gap-8 sm:grid-cols-2 lg:grid-cols-4">
                    {(featured || []).map((product) => (
                        <ProductCard key={product.id} product={product} />
                    ))}
                </div>
                {(featured || []).length === 0 && (
                    <p className="rounded-xl border border-dashed border-[var(--color-ink)]/20 px-6 py-10 text-sm text-[var(--color-ink)]/60">
                        No products yet. Configure Shopify credentials and run <code>php artisan shopify:sync-catalog</code>.
                    </p>
                )}
            </section>

            {(collections || []).length > 0 && (
                <section className="border-t border-[var(--color-ink)]/10 bg-white/40">
                    <div className="mx-auto max-w-6xl px-6 py-20">
                        <h2 className="font-serif text-3xl">Collections</h2>
                        <div className="mt-10 grid gap-6 md:grid-cols-3">
                            {collections.map((collection) => (
                                <Link
                                    key={collection.id}
                                    href={`/collections/${collection.handle}`}
                                    className="group relative block aspect-[5/4] overflow-hidden bg-[var(--color-sand)]"
                                >
                                    {collection.image_url && (
                                        <img
                                            src={collection.image_url}
                                            alt=""
                                            className="absolute inset-0 h-full w-full object-cover transition duration-700 group-hover:scale-105"
                                        />
                                    )}
                                    <div className="absolute inset-0 bg-[var(--color-ink)]/35" />
                                    <div className="absolute inset-x-0 bottom-0 p-5 text-white">
                                        <h3 className="font-serif text-2xl">{collection.title}</h3>
                                    </div>
                                </Link>
                            ))}
                        </div>
                    </div>
                </section>
            )}
        </StorefrontLayout>
    );
}
