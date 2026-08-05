import { Head, Link } from '@inertiajs/react';
import StorefrontLayout from '../Layouts/StorefrontLayout';
import { useCart } from '../hooks/useCart';

export default function Cart() {
    const { cart, loading, busy, error, updateLine, removeLine, checkout } = useCart();

    return (
        <StorefrontLayout>
            <Head title="Bag" />

            <section className="mx-auto max-w-3xl px-6 py-16">
                <h1 className="font-serif text-4xl animate-rise">Bag</h1>

                {loading && <p className="mt-8 text-sm text-[var(--color-ink)]/60">Loading…</p>}

                {!loading && (!cart || cart.totalQuantity === 0) && (
                    <div className="mt-8 space-y-4">
                        <p className="text-[var(--color-ink)]/70">Your bag is empty.</p>
                        <Link href="/search" className="inline-flex text-sm underline-offset-4 hover:underline">
                            Continue browsing
                        </Link>
                    </div>
                )}

                <div className="mt-10 space-y-6">
                    {(cart?.lines || []).map((line) => (
                        <div key={line.id} className="flex gap-4 border-b border-[var(--color-ink)]/10 pb-6">
                            {line.image ? (
                                <img src={line.image} alt="" className="h-28 w-22 object-cover" />
                            ) : (
                                <div className="h-28 w-22 bg-[var(--color-sand)]" />
                            )}
                            <div className="flex-1">
                                <p className="font-medium">{line.title}</p>
                                {line.variant_title && line.variant_title !== 'Default Title' && (
                                    <p className="text-sm text-[var(--color-ink)]/60">{line.variant_title}</p>
                                )}
                                <p className="mt-1 text-sm">
                                    {line.price ? `$${Number(line.price).toFixed(2)}` : ''}
                                </p>
                                <div className="mt-3 flex items-center gap-3 text-sm">
                                    <button
                                        type="button"
                                        disabled={busy}
                                        onClick={() => updateLine(line.id, Math.max(0, line.quantity - 1))}
                                        className="h-8 w-8 rounded border border-[var(--color-ink)]/20"
                                    >
                                        −
                                    </button>
                                    <span>{line.quantity}</span>
                                    <button
                                        type="button"
                                        disabled={busy}
                                        onClick={() => updateLine(line.id, line.quantity + 1)}
                                        className="h-8 w-8 rounded border border-[var(--color-ink)]/20"
                                    >
                                        +
                                    </button>
                                    <button
                                        type="button"
                                        disabled={busy}
                                        onClick={() => removeLine(line.id)}
                                        className="ml-auto underline-offset-4 hover:underline"
                                    >
                                        Remove
                                    </button>
                                </div>
                            </div>
                        </div>
                    ))}
                </div>

                {cart?.totalQuantity > 0 && (
                    <div className="mt-10">
                        <div className="mb-4 flex justify-between text-sm">
                            <span>Subtotal</span>
                            <span>
                                {cart.subtotal
                                    ? `${cart.currency || ''} ${Number(cart.subtotal).toFixed(2)}`
                                    : '—'}
                            </span>
                        </div>
                        {error && <p className="mb-3 text-sm text-red-700">{error}</p>}
                        <button
                            type="button"
                            disabled={busy}
                            onClick={() => checkout()}
                            className="w-full rounded-full bg-[var(--color-moss)] px-6 py-3 text-sm font-medium text-white transition hover:bg-[var(--color-ink)] disabled:opacity-50"
                        >
                            Checkout with Shopify
                        </button>
                    </div>
                )}
            </section>
        </StorefrontLayout>
    );
}
