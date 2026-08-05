import { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react';

const CartContext = createContext(null);

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
}

async function request(url, options = {}) {
    const response = await fetch(url, {
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken(),
            'X-Requested-With': 'XMLHttpRequest',
            ...(options.headers || {}),
        },
        credentials: 'same-origin',
        ...options,
    });

    const data = await response.json().catch(() => ({}));

    if (!response.ok) {
        throw new Error(data.message || 'Request failed');
    }

    return data;
}

export function CartProvider({ children }) {
    const [cart, setCart] = useState(null);
    const [loading, setLoading] = useState(true);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState(null);

    const refresh = useCallback(async () => {
        setLoading(true);
        setError(null);
        try {
            const data = await request('/api/cart');
            setCart(data.cart);
            return data.cart;
        } catch (e) {
            setError(e.message);
            throw e;
        } finally {
            setLoading(false);
        }
    }, []);

    useEffect(() => {
        refresh().catch(() => {
            // Initial load errors surface via `error` state.
        });
    }, [refresh]);

    const addItem = useCallback(async (merchandiseId, quantity = 1) => {
        setBusy(true);
        setError(null);
        try {
            const data = await request('/api/cart/add', {
                method: 'POST',
                body: JSON.stringify({ merchandiseId, quantity }),
            });

            if (!data.cart?.id) {
                throw new Error(data.message || 'Unable to add item to bag.');
            }

            setCart(data.cart);
            return data.cart;
        } catch (e) {
            setError(e.message);
            throw e;
        } finally {
            setBusy(false);
        }
    }, []);

    const updateLine = useCallback(async (lineId, quantity) => {
        setBusy(true);
        setError(null);
        try {
            const data = await request('/api/cart/update', {
                method: 'PATCH',
                body: JSON.stringify({ lineId, quantity }),
            });
            setCart(data.cart);
            return data.cart;
        } catch (e) {
            setError(e.message);
            throw e;
        } finally {
            setBusy(false);
        }
    }, []);

    const removeLine = useCallback(async (lineId) => {
        setBusy(true);
        setError(null);
        try {
            const data = await request('/api/cart/remove', {
                method: 'DELETE',
                body: JSON.stringify({ lineId }),
            });
            setCart(data.cart);
            return data.cart;
        } catch (e) {
            setError(e.message);
            throw e;
        } finally {
            setBusy(false);
        }
    }, []);

    const checkout = useCallback(async () => {
        setBusy(true);
        setError(null);
        try {
            const data = await request('/api/cart/checkout', { method: 'POST' });
            if (data.checkoutUrl) {
                window.location.href = data.checkoutUrl;
            }
            return data;
        } catch (e) {
            setError(e.message);
            throw e;
        } finally {
            setBusy(false);
        }
    }, []);

    const value = useMemo(
        () => ({
            cart,
            loading,
            busy,
            error,
            refresh,
            addItem,
            updateLine,
            removeLine,
            checkout,
            quantity: cart?.totalQuantity ?? 0,
        }),
        [cart, loading, busy, error, refresh, addItem, updateLine, removeLine, checkout],
    );

    return <CartContext.Provider value={value}>{children}</CartContext.Provider>;
}

export function useCart() {
    const context = useContext(CartContext);

    if (!context) {
        throw new Error('useCart must be used within a CartProvider');
    }

    return context;
}
