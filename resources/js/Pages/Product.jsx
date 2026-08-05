import { Head } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import StorefrontLayout from '../Layouts/StorefrontLayout';
import { useCart } from '../hooks/useCart';

export default function Product({ product }) {
    const { addItem, busy, error } = useCart();
    const [activeImage, setActiveImage] = useState(
        product.featured_image_url || product.images?.[0]?.url || null,
    );
    const [variantId, setVariantId] = useState(product.variants?.[0]?.shopify_gid || '');
    const [added, setAdded] = useState(false);

    const selected = useMemo(
        () => product.variants?.find((v) => v.shopify_gid === variantId),
        [product.variants, variantId],
    );

    const onAdd = async () => {
        if (!variantId) return;

        try {
            const cart = await addItem(variantId, 1);

            if (!cart?.totalQuantity) {
                return;
            }

            setAdded(true);
            setTimeout(() => setAdded(false), 2000);
        } catch {
            // Error is surfaced via useCart().error
        }
    };

    return (
        <StorefrontLayout>
            <Head title={product.title} />

            <section className="mx-auto grid max-w-6xl gap-10 px-6 py-16 lg:grid-cols-2">
                <div>
                    <div className="aspect-[4/5] overflow-hidden bg-[var(--color-sand)] animate-fade">
                        {activeImage ? (
                            <img
                                key={activeImage}
                                src={activeImage}
                                alt={product.title}
                                className="h-full w-full object-cover animate-fade"
                            />
                        ) : (
                            <div className="flex h-full items-center justify-center text-[var(--color-ink)]/40">
                                No image
                            </div>
                        )}
                    </div>
                    {(product.images || []).length > 1 && (
                        <div className="mt-4 flex gap-3 overflow-x-auto">
                            {product.images.map((image) => (
                                <button
                                    key={image.url}
                                    type="button"
                                    onClick={() => setActiveImage(image.url)}
                                    className={`h-20 w-16 shrink-0 overflow-hidden border ${
                                        activeImage === image.url
                                            ? 'border-[var(--color-moss)]'
                                            : 'border-transparent'
                                    }`}
                                >
                                    <img src={image.url} alt="" className="h-full w-full object-cover" />
                                </button>
                            ))}
                        </div>
                    )}
                </div>

                <div className="animate-rise lg:pt-8">
                    <p className="text-xs uppercase tracking-[0.22em] text-[var(--color-ink)]/50">Product</p>
                    <h1 className="mt-3 font-serif text-4xl md:text-5xl">{product.title}</h1>
                    <p className="mt-4 text-xl">
                        {selected ? `$${Number(selected.price).toFixed(2)}` : product.price_from ? `$${product.price_from}` : ''}
                    </p>

                    {(product.variants || []).length > 1 && (
                        <label className="mt-8 block text-sm">
                            <span className="text-[var(--color-ink)]/60">Variant</span>
                            <select
                                value={variantId}
                                onChange={(e) => setVariantId(e.target.value)}
                                className="mt-2 w-full rounded-md border border-[var(--color-ink)]/20 bg-white/70 px-3 py-2 outline-none focus:border-[var(--color-moss)]"
                            >
                                {product.variants.map((variant) => (
                                    <option key={variant.shopify_gid} value={variant.shopify_gid}>
                                        {variant.title} — ${Number(variant.price).toFixed(2)}
                                    </option>
                                ))}
                            </select>
                        </label>
                    )}

                    <button
                        type="button"
                        disabled={busy || !variantId}
                        onClick={onAdd}
                        className="mt-8 w-full rounded-full bg-[var(--color-moss)] px-6 py-3 text-sm font-medium text-white transition hover:bg-[var(--color-ink)] disabled:opacity-50 md:w-auto"
                    >
                        {added ? 'Added to bag' : busy ? 'Adding…' : 'Add to bag'}
                    </button>

                    {error && <p className="mt-3 text-sm text-red-700">{error}</p>}

                    {product.description_html && (
                        <div
                            className="prose prose-stone mt-10 max-w-none text-[var(--color-ink)]/75"
                            dangerouslySetInnerHTML={{ __html: product.description_html }}
                        />
                    )}
                </div>
            </section>
        </StorefrontLayout>
    );
}
