/**
 * ZYRA Checkout
 * Order review is rendered by Laravel from the server cart.
 * This file only syncs the bag into the session, then handles payment + place order.
 */

const ZyraCheckout = {
    ORDER_KEY: 'zyra_last_order',
    appliedDiscount: 0,
    appliedCouponCode: null,

    init() {
        if (window.location.pathname.includes('/checkout')) {
            this.initCheckoutPage();
        } else if (window.location.pathname.includes('/order-success')) {
            this.initOrderSuccessPage();
        }
    },

    csrfHeaders() {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        return {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrfToken
        };
    },

    readBrowserCart() {
        try {
            const raw = localStorage.getItem('zyra_cart');
            return raw ? JSON.parse(raw) : [];
        } catch (e) {
            return [];
        }
    },

    initCheckoutPage() {
        const serverCart = Array.isArray(window.ZYRA_SERVER_CART) ? window.ZYRA_SERVER_CART : [];
        const browserCart = this.readBrowserCart();
        const alreadyTried = new URLSearchParams(window.location.search).get('cart_sync') === '1';

        // Copy shopping-bag items into the Laravel session, then reload checkout from the server.
        if (serverCart.length === 0 && browserCart.length > 0 && !alreadyTried) {
            fetch('/cart/sync', {
                method: 'POST',
                headers: this.csrfHeaders(),
                body: JSON.stringify({ items: browserCart })
            })
                .then(() => {
                    const url = new URL(window.location.href);
                    url.searchParams.set('cart_sync', '1');
                    window.location.replace(url.toString());
                })
                .catch(() => {
                    this.fillOrderReview(browserCart);
                    this.bindQuantitySteppers();
                    this.bindCoupon();
                    this.bindPaymentSelectors();
                    this.bindPlaceOrder();
                });
            return;
        }

        if (serverCart.length === 0 && browserCart.length > 0) {
            this.fillOrderReview(browserCart);
        }

        this.bindQuantitySteppers();
        this.bindCoupon();
        this.bindPaymentSelectors();
        this.bindPlaceOrder();
        this.syncInitialCoupon();
    },

    syncInitialCoupon() {
        // 1. If server already provided appliedCoupon:
        if (window.ZYRA_APPLIED_COUPON && window.ZYRA_APPLIED_COUPON.code) {
            this.appliedCouponCode = window.ZYRA_APPLIED_COUPON.code;
            this.appliedDiscount = Number(window.ZYRA_APPLIED_COUPON.discount) || 0;
            localStorage.setItem('zyra_coupon', JSON.stringify(window.ZYRA_APPLIED_COUPON));
            const removeBtn = document.getElementById('checkoutCouponRemoveBtn');
            if (removeBtn) removeBtn.addEventListener('click', () => this.removeCouponUI());
            return;
        }

        // 2. If server didn't have it in session, but localStorage has a saved coupon from the mini-cart:
        try {
            const raw = localStorage.getItem('zyra_coupon');
            if (raw) {
                const stored = JSON.parse(raw);
                if (stored && stored.code) {
                    const input = document.getElementById('checkoutCouponInput');
                    if (input) input.value = stored.code;
                    // Auto-apply this coupon to checkout so user doesn't have to enter it again
                    this.applyCouponDirect(stored.code);
                }
            }
        } catch (e) {}
    },

    applyCouponDirect(code) {
        const cleanCode = code ? code.trim().toUpperCase() : '';
        if (!cleanCode) return;
        const applyBtn = document.getElementById('checkoutCouponApplyBtn');
        const input = document.getElementById('checkoutCouponInput');
        if (applyBtn) applyBtn.disabled = true;

        fetch('/checkout/coupon/apply', {
            method: 'POST',
            headers: this.csrfHeaders(),
            body: JSON.stringify({ code: cleanCode })
        })
        .then(async res => {
            const data = await res.json().catch(() => ({}));
            if (res.ok && data.success && data.coupon) {
                this.appliedDiscount = data.pricing.discount;
                this.appliedCouponCode = data.coupon.code;
                localStorage.setItem('zyra_coupon', JSON.stringify({
                    code: data.coupon.code,
                    discount: data.pricing.discount,
                    type: data.coupon.type,
                    label: data.coupon.label
                }));
                this.renderAppliedCoupon(data.coupon);
                this.applyServerPricing(data.pricing);
            } else {
                localStorage.removeItem('zyra_coupon');
                if (applyBtn) {
                    applyBtn.disabled = false;
                    applyBtn.textContent = 'Apply';
                }
                if (input) {
                    input.disabled = false;
                }
            }
        })
        .catch(() => {})
        .finally(() => {
            if (applyBtn && !this.appliedCouponCode) applyBtn.disabled = false;
        });
    },

    fillOrderReview(cart) {
        const itemsContainer = document.getElementById('checkoutItemsList');
        const subtotalEl = document.getElementById('checkoutSubtotal');
        const shippingEl = document.getElementById('checkoutShipping');
        const totalEl = document.getElementById('checkoutTotal');
        if (!itemsContainer || !Array.isArray(cart) || cart.length === 0) return;

        let subtotal = 0;
        let html = '';
        cart.forEach(item => {
            const price = parseFloat(item.price) || 0;
            const qty = parseInt(item.quantity, 10) || 1;
            const itemTotal = price * qty;
            const dupLabel = item.dupatta === false ? ' | Without Dupatta' : (item.dupatta === true ? ' | With Dupatta' : '');
            subtotal += itemTotal;
            html += `
                <div class="checkout-item-row d-flex align-items-center gap-3 py-2 border-bottom" data-id="${item.id || ''}" data-price="${price}" data-size="${item.size || 'M'}" data-color="${item.color || ''}" data-dupatta="${item.dupatta === undefined ? '' : (item.dupatta ? '1' : '0')}">
                    <img src="${item.image || ''}" alt="${item.name || 'Item'}" style="width: 50px; height: 65px; object-fit: cover; border-radius: 4px;">
                    <div class="flex-grow-1 overflow-hidden">
                        <div class="text-truncate fw-semibold small">${item.name || 'Item'}</div>
                        <small class="text-muted d-block" style="font-size: 0.75rem;">Size: ${item.size || 'M'} | Color: ${item.color || 'Standard'}${dupLabel}</small>
                        <div class="zyra-qty-stepper mt-1" style="height: 28px;">
                            <button type="button" class="zyra-qty-btn checkout-qty-btn" data-dir="-1">−</button>
                            <input type="text" class="zyra-qty-input checkout-qty" value="${qty}" readonly style="width: 36px; height: 28px; font-size: 0.8rem;">
                            <button type="button" class="zyra-qty-btn checkout-qty-btn" data-dir="1">+</button>
                        </div>
                    </div>
                    <div class="fw-bold small text-nowrap checkout-line-total">₹${itemTotal}</div>
                </div>
            `;
        });
        itemsContainer.innerHTML = html;

        const shipping = 0;
        const total = subtotal + shipping;
        if (subtotalEl) subtotalEl.textContent = `₹${subtotal}`;
        if (shippingEl) shippingEl.textContent = shipping === 0 ? 'FREE' : `₹${shipping}`;
        if (totalEl) totalEl.textContent = `₹${total}`;
    },

    bindQuantitySteppers() {
        document.querySelectorAll('#checkoutItemsList .checkout-qty-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                this.changeCheckoutQty(e.currentTarget);
            });
        });

        // Bind remove (×) buttons on redesigned page
        document.querySelectorAll('#checkoutItemsList .checkout-remove-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const row = e.currentTarget.closest('.checkout-item-row');
                if (row) this.removeCheckoutRow(row);
            });
        });
    },

    async removeCheckoutRow(row) {
        const id     = row.dataset.id;
        const size   = row.dataset.size  || 'M';
        const color  = row.dataset.color || '';
        const dupatta = row.dataset.dupatta === '0' ? false : (row.dataset.dupatta === '1' ? true : null);

        // Animate out
        row.style.transition = 'opacity .25s, max-height .3s';
        row.style.overflow   = 'hidden';
        row.style.opacity    = '0';
        row.style.maxHeight  = row.offsetHeight + 'px';
        await new Promise(r => setTimeout(r, 20));
        row.style.maxHeight  = '0';
        await new Promise(r => setTimeout(r, 300));
        row.remove();

        // Sync server & browser cart
        const serverCart = Array.isArray(window.ZYRA_SERVER_CART) ? window.ZYRA_SERVER_CART : [];
        const matches    = (item) =>
            String(item.id) === String(id) &&
            String(item.size || 'M') === String(size) &&
            String(item.color || '') === String(color) &&
            (dupatta === null || !!item.dupatta === dupatta);
        const index = serverCart.findIndex(matches);

        try {
            await fetch('/cart/remove', {
                method: 'POST',
                headers: this.csrfHeaders(),
                body: JSON.stringify({ index, product_id: id, size, color })
            });
        } catch (_) {}

        // Sync browser cart
        const browserCart = this.readBrowserCart();
        const bIdx = browserCart.findIndex(item =>
            String(item.id) === String(id) &&
            String(item.size || 'M') === String(size) &&
            String(item.color || '') === String(color) &&
            (dupatta === null || !!item.dupatta === dupatta)
        );
        if (bIdx >= 0) {
            browserCart.splice(bIdx, 1);
            localStorage.setItem('zyra_cart', JSON.stringify(browserCart));
        }

        this.refreshCheckoutSummary();

        // Show empty state if no items remain
        const remaining = document.querySelectorAll('#checkoutItemsList .checkout-item-row');
        if (remaining.length === 0) {
            const list = document.getElementById('checkoutItemsList');
            if (list) {
                list.innerHTML = `
                    <div class="text-center py-4 text-muted">
                        <i class="bi bi-bag-x fs-2 d-block mb-2"></i>
                        <p class="small mb-2">Your shopping bag is empty.</p>
                        <a href="/shop" class="btn btn-sm btn-dark rounded-pill px-4">Explore Collection</a>
                    </div>`;
            }
        }
    },

    async changeCheckoutQty(btn) {
        const row = btn.closest('.checkout-item-row');
        if (!row) return;

        const id      = row.dataset.id;
        const size    = row.dataset.size  || 'M';
        const color   = row.dataset.color || '';
        const dupatta = row.dataset.dupatta === '0' ? false : (row.dataset.dupatta === '1' ? true : null);
        const dir     = parseInt(btn.dataset.dir, 10) || 0;
        const input   = row.querySelector('.checkout-qty');
        const currentQty = parseInt(input.value, 10) || 1;
        const newQty  = currentQty + dir;

        // Decrement to 0 → remove item
        if (newQty < 1) {
            await this.removeCheckoutRow(row);
            return;
        }

        const serverCart = Array.isArray(window.ZYRA_SERVER_CART) ? window.ZYRA_SERVER_CART : [];
        const matches    = (item) =>
            String(item.id) === String(id) &&
            String(item.size || 'M') === String(size) &&
            String(item.color || '') === String(color) &&
            (dupatta === null || !!item.dupatta === dupatta);
        const index = serverCart.findIndex(matches);

        try {
            const res  = await fetch('/cart/update', {
                method: 'POST',
                headers: this.csrfHeaders(),
                body: JSON.stringify({ index, quantity: newQty })
            });
            const data = await res.json();

            // Sync browser cart
            const browserCart = this.readBrowserCart();
            const bIdx = browserCart.findIndex(item =>
                String(item.id) === String(id) &&
                String(item.size || 'M') === String(size) &&
                String(item.color || '') === String(color) &&
                (dupatta === null || !!item.dupatta === dupatta)
            );
            if (bIdx >= 0) {
                browserCart[bIdx].quantity = newQty;
                localStorage.setItem('zyra_cart', JSON.stringify(browserCart));
            }

            const price = parseFloat(row.dataset.price) || 0;
            input.value = newQty;
            const lineTotal = row.querySelector('.checkout-line-total');
            if (lineTotal) lineTotal.textContent = `₹${Math.round(price * newQty)}`;

            this.refreshCheckoutSummary();

            if (window.ZyraApp && window.ZyraApp.updateCartUI) {
                window.ZyraApp.updateCartUI(data.cart);
            }
        } catch (err) {
            if (window.ZyraApp) {
                window.ZyraApp.showToast('Could not update quantity. Please try again.', 'danger');
            }
        }
    },

    refreshCheckoutSummary() {
        const subtotalEl = document.getElementById('checkoutSubtotal');
        const shippingEl = document.getElementById('checkoutShipping');
        const totalEl = document.getElementById('checkoutTotal');
        const discountEl = document.getElementById('checkoutDiscount');
        const discountRowEl = document.getElementById('checkoutDiscountRow');

        let subtotal = 0;
        document.querySelectorAll('#checkoutItemsList .checkout-item-row').forEach(row => {
            const qty = parseInt(row.querySelector('.checkout-qty')?.value, 10) || 0;
            const price = parseFloat(row.dataset.price) || 0;
            subtotal += price * qty;
        });

        const discount = this.appliedDiscount || 0;
        const shipping = 0;
        const total = (subtotal - discount) + shipping;

        if (subtotalEl) subtotalEl.textContent = `₹${subtotal}`;
        if (discountEl) discountEl.textContent = `-₹${discount}`;
        if (discountRowEl) discountRowEl.style.display = discount > 0 ? 'flex' : 'none';
        if (shippingEl) shippingEl.textContent = shipping === 0 ? 'FREE' : `₹${shipping}`;
        if (totalEl) totalEl.textContent = `₹${total}`;
    },

    bindCoupon() {
        const applyBtn = document.getElementById('checkoutCouponApplyBtn');
        const input = document.getElementById('checkoutCouponInput');
        if (!applyBtn || !input) return;

        const apply = () => {
            const code = input.value.trim().toUpperCase();
            if (!code) {
                if (window.ZyraApp) window.ZyraApp.showToast('Please enter a coupon code.', 'danger');
                return;
            }
            applyBtn.disabled = true;
            fetch('/checkout/coupon/apply', {
                method: 'POST',
                headers: this.csrfHeaders(),
                body: JSON.stringify({ code })
            })
            .then(async res => {
                const data = await res.json().catch(() => ({}));
                if (!res.ok) {
                    const msg = data.message || 'Coupon could not be applied.';
                    this.renderCouponMsg(msg, 'danger');
                    throw new Error(msg);
                }
                return data;
            })
            .then(data => {
                this.appliedDiscount = data.pricing.discount;
                this.appliedCouponCode = data.coupon.code;
                localStorage.setItem('zyra_coupon', JSON.stringify({
                    code: data.coupon.code,
                    discount: data.pricing.discount,
                    type: data.coupon.type,
                    label: data.coupon.label
                }));
                if (window.ZyraApp) window.ZyraApp.showToast(data.message, 'success');
                this.renderAppliedCoupon(data.coupon);
                this.applyServerPricing(data.pricing);
            })
            .catch(err => {
                if (err.message) this.renderCouponMsg(err.message, 'danger');
            })
            .finally(() => {
                if (!this.appliedCouponCode) applyBtn.disabled = false;
            });
        };

        applyBtn.addEventListener('click', apply);
        input.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') { e.preventDefault(); apply(); }
        });
    },

    renderCouponMsg(text, type = 'danger') {
        const el = document.getElementById('checkoutCouponMsg');
        if (!el) return;
        el.innerHTML = text ? `<span class="text-${type} fw-semibold">${text}</span>` : '';
    },

    renderAppliedCoupon(coupon) {
        const msg = document.getElementById('checkoutCouponMsg');
        const input = document.getElementById('checkoutCouponInput');
        const applyBtn = document.getElementById('checkoutCouponApplyBtn');
        if (input) {
            input.value = coupon.code;
            input.disabled = true;
        }
        if (applyBtn) {
            applyBtn.disabled = true;
            applyBtn.textContent = 'Applied';
        }
        if (!msg) return;
        msg.innerHTML = `
            <span class="d-flex align-items-center justify-content-between">
                <span class="text-success fw-semibold"><i class="bi bi-check-circle-fill me-1"></i>${coupon.code} applied (-₹${this.appliedDiscount})</span>
                <button type="button" class="btn btn-link btn-sm p-0 text-danger" id="checkoutCouponRemoveBtn">
                    <i class="bi bi-x-circle"></i> Remove
                </button>
            </span>
        `;
        const removeBtn = document.getElementById('checkoutCouponRemoveBtn');
        if (removeBtn) removeBtn.addEventListener('click', () => this.removeCouponUI());
    },

    async removeCouponUI() {
        try {
            const res = await fetch('/checkout/coupon/remove', {
                method: 'POST',
                headers: this.csrfHeaders()
            });
            const data = await res.json().catch(() => ({}));
            this.appliedDiscount = 0;
            this.appliedCouponCode = null;
            localStorage.removeItem('zyra_coupon');
            this.renderCouponMsg('');
            const input = document.getElementById('checkoutCouponInput');
            if (input) {
                input.value = '';
                input.disabled = false;
            }
            const applyBtn = document.getElementById('checkoutCouponApplyBtn');
            if (applyBtn) {
                applyBtn.disabled = false;
                applyBtn.textContent = 'Apply';
            }
            this.applyServerPricing(data.pricing);
            if (window.ZyraApp) window.ZyraApp.showToast('Coupon removed.', 'success');
        } catch (err) {
            if (window.ZyraApp) window.ZyraApp.showToast('Could not remove coupon.', 'danger');
        }
    },

    applyServerPricing(pricing) {
        const subtotalEl = document.getElementById('checkoutSubtotal');
        const discountEl = document.getElementById('checkoutDiscount');
        const discountCodeEl = document.getElementById('checkoutDiscountCode');
        const discountRowEl = document.getElementById('checkoutDiscountRow');
        const totalEl = document.getElementById('checkoutTotal');
        if (subtotalEl) subtotalEl.textContent = `₹${pricing.subtotal}`;
        if (discountEl) discountEl.textContent = `-₹${pricing.discount}`;
        if (discountCodeEl) discountCodeEl.textContent = this.appliedCouponCode || '';
        if (discountRowEl) discountRowEl.style.display = pricing.discount > 0 ? 'flex' : 'none';
        if (totalEl) totalEl.textContent = `₹${pricing.total}`;
    },

    getCheckoutMetaContext() {
        const serverCart = Array.isArray(window.ZYRA_SERVER_CART) ? window.ZYRA_SERVER_CART : [];
        const cart = serverCart.length > 0 ? serverCart : this.readBrowserCart();

        const contents = cart.map(item => ({
            id: String(item.id),
            quantity: parseInt(item.quantity, 10) || 1,
            item_price: Math.round((parseFloat(item.price) || 0) * 100) / 100
        }));

        const contentIds = contents.map(c => c.id);
        const numItems = contents.reduce((sum, c) => sum + c.quantity, 0);
        const rawCartSum = contents.reduce((sum, c) => sum + (c.item_price * c.quantity), 0);

        const totalEl = document.getElementById('checkoutTotal');
        const domText = totalEl ? totalEl.textContent.replace(/[^0-9.]/g, '') : '';
        const domValue = domText ? parseFloat(domText) : 0;
        const fallbackValue = Math.max(0, rawCartSum - (Number(this.appliedDiscount) || 0));
        const finalValue = Math.round(((domValue > 0 ? domValue : fallbackValue) || 0) * 100) / 100;

        return {
            value: finalValue,
            contentIds,
            contents,
            numItems
        };
    },

    bindPaymentSelectors() {
        const tabs   = document.querySelectorAll('.zyra-pay-tab');
        const panels = document.querySelectorAll('.zyra-pay-panel');

        if (!tabs.length) return;

        const switchTo = (method) => {
            // Update tab active state
            tabs.forEach(t => t.classList.toggle('active', t.dataset.method === method));

            // Show / hide panels with animation reset trick
            panels.forEach(p => {
                if (p.id === 'panel_' + method) {
                    p.classList.remove('d-none');
                    // Re-trigger animation
                    const inner = p.querySelector('.zyra-pay-panel-inner');
                    if (inner) {
                        inner.style.animation = 'none';
                        inner.offsetHeight; // reflow
                        inner.style.animation = '';
                    }
                } else {
                    p.classList.add('d-none');
                }
            });

            // Sync hidden radio input
            const radio = document.getElementById('pm_' + method);
            if (radio) radio.checked = true;
        };

        tabs.forEach(tab => {
            tab.addEventListener('click', () => {
                switchTo(tab.dataset.method);
                // Meta Pixel – AddPaymentInfo (fires each time user selects a payment method)
                if (window.zyraMeta) {
                    const metaCtx = this.getCheckoutMetaContext();
                    const payload = {
                        content_type: 'product',
                        payment_method: tab.dataset.method,
                        content_ids: metaCtx.contentIds,
                        contents: metaCtx.contents,
                        num_items: metaCtx.numItems
                    };
                    if (metaCtx.value > 0) {
                        payload.value = metaCtx.value;
                        payload.currency = 'INR';
                    }
                    window.zyraMeta.track('AddPaymentInfo', payload);
                }
            });
        });

        // Activate default (upi)
        switchTo('upi');
    },

    startRazorpay(config) {
        return new Promise((resolve, reject) => {
            if (typeof window.Razorpay === 'undefined') {
                reject(new Error('Razorpay checkout is unavailable. Please refresh and try again.'));
                return;
            }

            const options = {
                key: config.key_id,
                amount: config.amount,
                currency: config.currency || 'INR',
                name: config.name || 'ZYRA Fashion',
                description: config.description || '',
                order_id: config.order_id,
                remember_customer: false,
                prefill: config.prefill || {},
                readonly: config.readonly || { email: true, contact: true },
                theme: config.theme || { color: '#18181b' },
                handler: (response) => resolve(response),
                modal: {
                    ondismiss: () => reject(new Error('dismissed'))
                }
            };

            const rzp = new window.Razorpay(options);
            rzp.on('payment.failed', (response) => {
                reject(new Error(response?.error?.description || 'Payment failed. Please try again.'));
            });
            rzp.open();
        });
    },

    bindPlaceOrder() {
        const placeOrderBtn = document.getElementById('placeOrderBtn');
        const form = document.getElementById('checkoutForm');

        if (!placeOrderBtn || !form) return;

        placeOrderBtn.addEventListener('click', (e) => {
            e.preventDefault();

            if (!form.checkValidity()) {
                form.reportValidity();
                if (window.ZyraApp) {
                    window.ZyraApp.showToast('Please fill all required shipping details correctly.', 'danger');
                }
                return;
            }

            const firstName = document.getElementById('firstName')?.value.trim();
            const lastName = document.getElementById('lastName')?.value.trim();
            const email = document.getElementById('email')?.value.trim();
            const phone = document.getElementById('phone')?.value.trim();
            const address = document.getElementById('address')?.value.trim();
            const apartment = document.getElementById('apartment')?.value.trim() || '';
            const city = document.getElementById('city')?.value.trim();
            const state = document.getElementById('state')?.value.trim();
            const pincode = document.getElementById('pincode')?.value.trim();
            const paymentMethodEl = document.querySelector('input[name="paymentMethod"]:checked');
            const paymentMethod = paymentMethodEl ? paymentMethodEl.value : 'upi';

            const paymentLabels = {
                'upi': 'UPI (Google Pay / PhonePe / Paytm)',
                'card': 'Credit / Debit Card',
                'netbanking': 'Net Banking'
            };

            const items = this.readBrowserCart();
            let couponCode = this.appliedCouponCode || '';
            if (!couponCode) {
                try {
                    const couponData = localStorage.getItem('zyra_coupon');
                    if (couponData) {
                        couponCode = JSON.parse(couponData).code || '';
                    }
                } catch (err) {}
            }

            const orderData = {
                orderId: '',
                orderDate: new Date().toLocaleDateString('en-IN', {
                    day: 'numeric',
                    month: 'long',
                    year: 'numeric'
                }),
                customer: { name: `${firstName} ${lastName}`, email, phone },
                shippingAddress: { address, apartment, city, state, pincode },
                paymentMethod: paymentLabels[paymentMethod] || paymentMethod,
                items,
                total: document.getElementById('checkoutTotal')?.textContent || ''
            };

            placeOrderBtn.disabled = true;
            placeOrderBtn.innerHTML = `<span class="spinner-border spinner-border-sm me-2"></span> Processing Order...`;

            fetch('/checkout/place-order', {
                method: 'POST',
                headers: this.csrfHeaders(),
                body: JSON.stringify({
                    first_name: firstName,
                    last_name: lastName,
                    email,
                    phone,
                    address,
                    apartment,
                    city,
                    state,
                    pincode,
                    payment_method: paymentMethod,
                    items,
                    coupon_code: couponCode,
                    notes: ''
                })
            })
                .then(res => {
                    if (res.status === 401 || res.status === 403) {
                        placeOrderBtn.disabled = false;
                        placeOrderBtn.innerHTML = `Place Order <i class="bi bi-check-lg ms-1"></i>`;
                        if (window.ZyraApp) {
                            window.ZyraApp.requireLogin('Please login to complete your purchase.');
                        }
                        return null;
                    }
                    return res.json();
                })
                .then(data => {
                    if (!data) return;
                    if (!data.success) {
                        placeOrderBtn.disabled = false;
                        placeOrderBtn.innerHTML = `Place Order <i class="bi bi-check-lg ms-1"></i>`;
                        if (window.ZyraApp) {
                            window.ZyraApp.showToast(data.message || 'Error processing order. Please try again.', 'danger');
                        }
                        return;
                    }

                    if (data.requires_payment) {
                        return this.completeOnlinePayment(data, placeOrderBtn, orderData);
                    }

                    orderData.orderId = data.order_number;
                    localStorage.setItem(this.ORDER_KEY, JSON.stringify(orderData));
                    localStorage.removeItem('zyra_cart');
                    window.location.href = data.redirect || ('/order-success/' + data.order_number);
                })
                .catch(() => {
                    placeOrderBtn.disabled = false;
                    placeOrderBtn.innerHTML = `Place Order <i class="bi bi-check-lg ms-1"></i>`;
                    if (window.ZyraApp) {
                        window.ZyraApp.showToast('Could not place the order. Please try again.', 'danger');
                    }
                });
        });
    },

    async completeOnlinePayment(data, placeOrderBtn, orderData) {
        let result;
        try {
            result = await this.startRazorpay(data.razorpay);
        } catch (err) {
            placeOrderBtn.disabled = false;
            placeOrderBtn.innerHTML = `Place Order <i class="bi bi-check-lg ms-1"></i>`;
            if (window.ZyraApp) {
                const msg = err?.message === 'dismissed'
                    ? 'Payment was cancelled. You can try again.'
                    : (err.message || 'Payment could not be completed. Please try again.');
                window.ZyraApp.showToast(msg, 'danger');
            }
            window.location.reload();
            return;
        }

        placeOrderBtn.disabled = true;
        placeOrderBtn.innerHTML = `<span class="spinner-border spinner-border-sm me-2"></span> Verifying Payment...`;

        try {
            const verifyRes = await fetch('/checkout/payment/verify', {
                method: 'POST',
                headers: this.csrfHeaders(),
                body: JSON.stringify(result)
            });

            let data = { success: false };
            try { data = await verifyRes.json(); } catch (err) {}

            if (!verifyRes.ok || !data.success) {
                if (data.payment_received) {
                    // Money was taken but the order could not be created. Clear the bag and coupon
                    // so the paid-for item does not keep sitting on the cart page.
                    localStorage.removeItem('zyra_cart');
                    localStorage.removeItem('zyra_coupon');
                    placeOrderBtn.disabled = true;
                    placeOrderBtn.innerHTML = `Payment received — Contact support`;
                    if (window.ZyraApp) {
                        window.ZyraApp.showToast(data.message || 'Payment received but your order could not be created. Please contact support.', 'danger');
                    }
                    return;
                }

                placeOrderBtn.disabled = false;
                placeOrderBtn.innerHTML = `Place Order <i class="bi bi-check-lg ms-1"></i>`;
                if (window.ZyraApp) {
                    window.ZyraApp.showToast(data.message || 'Payment verification failed. Please contact support.', 'danger');
                }
                if (data.requires_payment) {
                    window.location.reload();
                }
                return;
            }

            orderData.orderId = data.order_number;
            localStorage.setItem(this.ORDER_KEY, JSON.stringify(orderData));
            localStorage.removeItem('zyra_cart');
            window.location.href = data.redirect || ('/order-success/' + data.order_number);
        } catch (err) {
            placeOrderBtn.disabled = false;
            placeOrderBtn.innerHTML = `Place Order <i class="bi bi-check-lg ms-1"></i>`;
            if (window.ZyraApp) {
                window.ZyraApp.showToast('Payment received but could not be verified. Please contact support.', 'danger');
            }
        }
    },

    initOrderSuccessPage() {
        const orderDataRaw = localStorage.getItem(this.ORDER_KEY);
        if (!orderDataRaw) {
            return;
        }

        try {
            const order = JSON.parse(orderDataRaw);
            const orderIdEl = document.getElementById('successOrderId');
            const orderDateEl = document.getElementById('successOrderDate');
            const paymentEl = document.getElementById('successPaymentMethod');
            const addressEl = document.getElementById('successAddress');
            const totalEl = document.getElementById('successTotal');
            const itemsListEl = document.getElementById('successItemsList');

            if (orderIdEl) orderIdEl.textContent = order.orderId;
            if (orderDateEl) orderDateEl.textContent = order.orderDate;
            if (paymentEl) paymentEl.textContent = order.paymentMethod;
            if (totalEl && order.total) totalEl.textContent = order.total;

            if (addressEl && order.shippingAddress) {
                const a = order.shippingAddress;
                addressEl.innerHTML = `
                    <strong>${order.customer.name}</strong><br>
                    ${a.address} ${a.apartment ? ', ' + a.apartment : ''}<br>
                    ${a.city}, ${a.state} - ${a.pincode}<br>
                    Phone: ${order.customer.phone}
                `;
            }

            if (itemsListEl && order.items) {
                let html = '';
                order.items.forEach(item => {
                    const dupLabel = item.dupatta === false ? ' | Without Dupatta' : (item.dupatta === true ? ' | With Dupatta' : '');
                    html += `
                        <div class="d-flex align-items-center justify-content-between py-2 border-bottom">
                            <div class="d-flex align-items-center gap-3">
                                <img src="${item.image}" alt="${item.name}" style="width: 45px; height: 60px; object-fit: cover; border-radius: 4px;">
                                <div>
                                    <div class="fw-semibold small">${item.name}</div>
                                    <small class="text-muted">Size: ${item.size} | Color: ${item.color}${dupLabel} | Qty: ${item.quantity}</small>
                                </div>
                            </div>
                            <span class="fw-bold small">₹${item.price * item.quantity}</span>
                        </div>
                    `;
                });
                itemsListEl.innerHTML = html;
            }
        } catch (e) {
            console.error('Error parsing order data', e);
        }
    }
};

window.ZyraCheckout = ZyraCheckout;

document.addEventListener('DOMContentLoaded', () => {
    ZyraCheckout.init();
});
