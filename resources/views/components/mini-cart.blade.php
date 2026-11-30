<!-- Offcanvas Mini Cart Drawer (Modern Bag & Offers Design) -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="zyraMiniCart" aria-labelledby="zyraMiniCartLabel" style="width: 440px; max-width: 95vw;">
    <div class="offcanvas-header border-bottom py-3 px-3">
        <div class="d-flex align-items-center gap-2">
            <h5 class="offcanvas-title fw-bold mb-0" id="zyraMiniCartLabel" style="font-size: 1.15rem;">
                My Bag
            </h5>
            <span id="miniCartItemCountBadge" class="badge rounded-pill bg-light text-dark border fw-normal" style="font-size: 0.8rem;">
                0 items
            </span>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    
    <div class="offcanvas-body d-flex flex-column p-0">
        <!-- Scrollable Body Content -->
        <div class="flex-grow-1 overflow-y-auto px-3 py-2" id="miniCartScrollBody">
            <!-- Dynamic Items Container populated by cart.js -->
            <div id="miniCartItemsContainer">
                <!-- Populated via ZyraCart.renderMiniCart() -->
            </div>
        </div>

        <!-- Sticky Mini Cart Footer -->
        <div class="border-top p-3 bg-white mt-auto shadow-sm" id="miniCartFooter">
            <!-- Dynamic Savings Strip (matches design banner) -->
            <div id="miniCartSavingsStrip" class="py-2 px-3 mb-2 rounded text-center small fw-semibold" style="background: #F3E8FF; color: #5B21B6; display: none;">
                You are saving <strong id="miniCartSavingsValue">₹0</strong> on this order.
            </div>

            <!-- Price Breakdown & Checkout Action -->
            <div class="d-flex justify-content-between align-items-center mb-1">
                <div>
                    <div class="small text-muted" style="font-size: 0.72rem;">Total Payable</div>
                    <div class="d-flex align-items-baseline gap-1">
                        <span id="miniCartOriginalPrice" class="text-muted text-decoration-line-through small" style="display: none;">₹0</span>
                        <span id="miniCartSubtotal" class="fw-bold fs-5 text-dark">₹0</span>
                        <span id="miniCartDiscountBadge" class="badge bg-success-subtle text-success small" style="display: none; font-size: 0.7rem;"></span>
                    </div>
                </div>
                <a href="{{ route('checkout') }}" id="miniCartCheckoutBtn" class="btn text-white fw-bold px-4 py-2" style="background-color: #581C87; min-width: 140px; border-radius: 6px; letter-spacing: 0.5px;">
                    CHECKOUT
                </a>
            </div>

            <div class="d-flex justify-content-between align-items-center mt-2">
                <span class="text-muted" style="font-size: 0.72rem;">Taxes & shipping calculated at checkout</span>
                <a href="{{ route('cart') }}" id="miniCartViewCartBtn" class="text-secondary small text-decoration-underline" style="font-size: 0.75rem;">
                    View Full Bag
                </a>
            </div>
        </div>
    </div>
</div>
