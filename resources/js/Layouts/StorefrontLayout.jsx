import { Link, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { useCart } from '../hooks/useCart';

export default function StorefrontLayout({ children }) {
    const { brand } = usePage().props;
    const { cart, quantity, updateLine, removeLine, checkout, busy, error, refresh } = useCart();
    const [drawerOpen, setDrawerOpen] = useState(false);
    const [query, setQuery] = useState('');

    useEffect(() => {
        if (drawerOpen) {
            document.body.style.overflow = 'hidden';
            refresh().catch(() => {
                // Keep drawer usable; error is shown from cart state.
            });
        } else {
            document.body.style.overflow = '';
        }
        return () => {
            document.body.style.overflow = '';
        };
    }, [drawerOpen, refresh]);

    return (
        <div className="min-h-screen">
            <header className="relative z-20 border-b border-[var(--color-ink)]/10 backdrop-blur-md">
                <div className="mx-auto flex max-w-6xl items-center justify-between gap-6 px-6 py-5">
                    <Link href="/" className="group">
                        <span className="font-serif text-2xl tracking-[0.08em] text-[var(--color-ink)] transition group-hover:text-[var(--color-moss)]">
                            {brand?.name || 'Aether'}
                        </span>
                    </Link>

                    <form
                        action="/search"
                        className="hidden max-w-xs flex-1 md:block"
                        onSubmit={(e) => {
                            if (!query.trim()) e.preventDefault();
                        }}
                    >
                        <input
                            name="q"
                            value={query}
                            onChange={(e) => setQuery(e.target.value)}
                            placeholder="Search the archive"
                            className="w-full rounded-full border border-[var(--color-ink)]/15 bg-white/50 px-4 py-2 text-sm outline-none transition focus:border-[var(--color-moss)]"
                        />
                    </form>

                    <nav className="flex items-center gap-5 text-sm">
                        <Link href="/search" className="md:hidden hover:text-[var(--color-moss)]">
                            Search
                        </Link>
                        <button
                            type="button"
                            onClick={() => setDrawerOpen(true)}
                            className="relative rounded-full border border-[var(--color-ink)]/20 px-4 py-2 transition hover:border-[var(--color-moss)] hover:text-[var(--color-moss)]"
                        >
                            Bag
                            {quantity > 0 && (
                                <span className="ml-2 inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-[var(--color-moss)] px-1 text-xs text-white">
                                    {quantity}
                                </span>
                            )}
                        </button>
                    </nav>
                </div>
            </header>

            <main>{children}</main>

            <footer className="mt-24 border-t border-[var(--color-ink)]/10">
                <div className="mx-auto flex max-w-6xl flex-col gap-2 px-6 py-10 text-sm text-[var(--color-ink)]/70 md:flex-row md:items-center md:justify-between">
                    <p className="font-serif text-lg text-[var(--color-ink)]">{brand?.name || 'Aether'}</p>
                    <p>{brand?.tagline || 'Objects made for everyday ritual.'}</p>
                </div>
            </footer>

            {drawerOpen && (
                <div className="fixed inset-0 z-50 flex justify-end">
                    <button
                        type="button"
                        aria-label="Close cart"
                        className="absolute inset-0 bg-[var(--color-ink)]/40 animate-fade"
                        onClick={() => setDrawerOpen(false)}
                    />
                    <aside className="relative z-10 flex h-full w-full max-w-md flex-col bg-[var(--color-mist)] shadow-2xl animate-drawer">
                        <div className="flex items-center justify-between border-b border-[var(--color-ink)]/10 px-6 py-5">
                            <h2 className="font-serif text-2xl">Your bag</h2>
                            <button type="button" onClick={() => setDrawerOpen(false)} className="text-sm underline-offset-4 hover:underline">
                                Close
                            </button>
                        </div>

                        <div className="flex-1 space-y-4 overflow-y-auto px-6 py-6">
                            {(cart?.lines || []).length === 0 && (
                                <p className="text-sm text-[var(--color-ink)]/60">Your bag is empty.</p>
                            )}
                            {(cart?.lines || []).map((line) => (
                                <div key={line.id} className="flex gap-4 border-b border-[var(--color-ink)]/10 pb-4">
                                    {line.image ? (
                                        <img src={line.image} alt="" className="h-20 w-16 object-cover" />
                                    ) : (
                                        <div className="h-20 w-16 bg-[var(--color-sand)]" />
                                    )}
                                    <div className="flex-1">
                                        <p className="font-medium">{line.title}</p>
                                        {line.variant_title && line.variant_title !== 'Default Title' && (
                                            <p className="text-sm text-[var(--color-ink)]/60">{line.variant_title}</p>
                                        )}
                                        <div className="mt-2 flex items-center gap-3 text-sm">
                                            <button
                                                type="button"
                                                disabled={busy}
                                                onClick={() => updateLine(line.id, Math.max(0, line.quantity - 1))}
                                                className="h-7 w-7 rounded border border-[var(--color-ink)]/20"
                                            >
                                                −
                                            </button>
                                            <span>{line.quantity}</span>
                                            <button
                                                type="button"
                                                disabled={busy}
                                                onClick={() => updateLine(line.id, line.quantity + 1)}
                                                className="h-7 w-7 rounded border border-[var(--color-ink)]/20"
                                            >
                                                +
                                            </button>
                                            <button
                                                type="button"
                                                disabled={busy}
                                                onClick={() => removeLine(line.id)}
                                                className="ml-auto text-[var(--color-ink)]/50 underline-offset-4 hover:underline"
                                            >
                                                Remove
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            ))}
                        </div>

                        <div className="border-t border-[var(--color-ink)]/10 px-6 py-5">
                            {error && <p className="mb-3 text-sm text-red-700">{error}</p>}
                            <div className="mb-4 flex justify-between text-sm">
                                <span>Subtotal</span>
                                <span>
                                    {cart?.subtotal
                                        ? `${cart.currency || ''} ${Number(cart.subtotal).toFixed(2)}`
                                        : '—'}
                                </span>
                            </div>
                            <button
                                type="button"
                                disabled={busy || !cart?.totalQuantity}
                                onClick={() => checkout()}
                                className="w-full rounded-full bg-[var(--color-moss)] px-5 py-3 text-sm font-medium text-white transition hover:bg-[var(--color-ink)] disabled:opacity-50"
                            >
                                Checkout with Shopify
                            </button>
                        </div>
                    </aside>
                </div>
            )}
        </div>
    );
}
