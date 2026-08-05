import { Link } from '@inertiajs/react';

export default function ProductCard({ product }) {
    return (
        <Link href={`/products/${product.handle}`} className="group block">
            <div className="aspect-[4/5] overflow-hidden bg-[var(--color-sand)]">
                {product.featured_image_url || product.images?.[0]?.url ? (
                    <img
                        src={product.featured_image_url || product.images[0].url}
                        alt={product.title}
                        className="h-full w-full object-cover transition duration-700 group-hover:scale-[1.03]"
                    />
                ) : (
                    <div className="flex h-full items-center justify-center text-sm text-[var(--color-ink)]/40">
                        No image
                    </div>
                )}
            </div>
            <div className="mt-3 flex items-baseline justify-between gap-3">
                <h3 className="font-medium tracking-tight">{product.title}</h3>
                {product.price_from && (
                    <p className="text-sm text-[var(--color-ink)]/70">${product.price_from}</p>
                )}
            </div>
        </Link>
    );
}
