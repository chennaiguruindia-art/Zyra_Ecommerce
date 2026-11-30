<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\CustomerActivity;
use App\Services\ActivityTracker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CartController extends Controller
{
    public function add(Request $request)
    {
        $data = $request->validate([
            'product_id' => 'required|integer|exists:products,id',
            'size' => 'nullable|string',
            'color' => 'nullable|string',
            'quantity' => 'nullable|integer|min:1',
            'dupatta' => 'nullable|boolean',
        ]);

        // Bypass the visibility scope so hidden products get a clear 422
        // message instead of a raw ModelNotFound 404.
        $product = Product::query()
            ->withoutGlobalScope(\App\Models\Scopes\ProductVisibleScope::class)
            ->with(['category', 'sizes', 'colors', 'images'])
            ->find($data['product_id']);

        if (!$product || !$product->is_visible) {
            return response()->json(['success' => false, 'message' => 'This item is no longer available.'], 422);
        }

        $qty = (int) ($data['quantity'] ?? 1);
        $size = $data['size'] ?? null;
        $withDupatta = filter_var($data['dupatta'] ?? true, FILTER_VALIDATE_BOOLEAN);

        if (!$product->in_stock) {
            return response()->json(['success' => false, 'message' => 'This item is currently out of stock.'], 422);
        }

        // Per-size availability check (falls back to the product total for legacy sizes).
        $availableForSize = $product->stockForSize($size);
        if ($availableForSize <= 0) {
            $sizeLabel = $size ? " Size {$size} is" : 'This item is';
            return response()->json(['success' => false, 'message' => "{$sizeLabel} currently out of stock."], 422);
        }

        $catalog = $product->toCatalogArray();
        $cart = session()->get('cart', []);
        $key = $product->id . '|' . ($size ?? 'M') . '|' . ($data['color'] ?? ($catalog['colors'][0] ?? 'Standard')) . '|' . ($withDupatta ? '1' : '0');
        $price = $withDupatta ? (float) $product->price : $product->withoutDupattaPrice();

        $existingQty = isset($cart[$key]) ? (int) $cart[$key]['quantity'] : 0;
        if ($existingQty + $qty > $availableForSize) {
            $left = max(0, $availableForSize - $existingQty);
            return response()->json([
                'success' => false,
                'message' => $left <= 0
                    ? "No more stock available for size {$size}."
                    : "Only {$left} unit(s) left in size {$size}.",
            ], 422);
        }

        if (isset($cart[$key])) {
            $cart[$key]['quantity'] += $qty;
        } else {
            $cart[$key] = [
                'id' => $product->id,
                'name' => $product->name,
                'price' => $price,
                'old_price' => $product->old_price ? (float) $product->old_price : null,
                'image' => $catalog['image'],
                'category' => $catalog['category'],
                'size' => $size ?? ($catalog['sizes'][0] ?? 'M'),
                'color' => $data['color'] ?? ($catalog['colors'][0] ?? 'Standard'),
                'dupatta' => $withDupatta,
                'quantity' => $qty,
            ];
        }

        session(['cart' => $cart]);

        ActivityTracker::track(CustomerActivity::CART_ADDED, $product->id, [
            'size' => $size,
            'color' => $data['color'] ?? ($catalog['colors'][0] ?? 'Standard'),
            'quantity' => $qty,
        ]);

        $pricingBreakdown = app(\App\Services\PricingService::class)->breakdown();

        return response()->json([
            'success' => true,
            'cart' => $this->resolvedCart(),
            'count' => array_sum(array_column($this->resolvedCart(), 'quantity')),
            'pricing' => $pricingBreakdown,
        ]);
    }

    public function sync(Request $request)
    {
        $data = $request->validate([
            'items' => 'nullable|array',
            'items.*.id' => 'required|integer',
            'items.*.quantity' => 'nullable|integer|min:1',
            'items.*.size' => 'nullable|string',
            'items.*.color' => 'nullable|string',
            'items.*.dupatta' => 'nullable|boolean',
        ]);

        $items = $data['items'] ?? [];
        if (!empty($items)) {
            $this->replaceCartFromItems($items);
        }

        $pricingBreakdown = app(\App\Services\PricingService::class)->breakdown();

        return response()->json([
            'success' => true,
            'cart' => $this->resolvedCart(),
            'count' => array_sum(array_column($this->resolvedCart(), 'quantity')),
            'pricing' => $pricingBreakdown,
        ]);
    }

    public function replaceCartFromItems(array $items): void
    {
        $cart = [];

        foreach ($items as $item) {
            $product = Product::query()
                ->with(['category', 'sizes', 'colors', 'images'])
                ->find($item['id'] ?? 0);

            if (!$product) {
                continue;
            }

            $catalog = $product->toCatalogArray();
            $size = $item['size'] ?? ($catalog['sizes'][0] ?? 'M');
            $color = $item['color'] ?? ($catalog['colors'][0] ?? 'Standard');
            $withDupatta = filter_var($item['dupatta'] ?? true, FILTER_VALIDATE_BOOLEAN);
            $qty = max(1, (int) ($item['quantity'] ?? 1));
            $key = $product->id . '|' . $size . '|' . $color . '|' . ($withDupatta ? '1' : '0');
            $price = $withDupatta ? (float) $product->price : $product->withoutDupattaPrice();

            if (isset($cart[$key])) {
                $cart[$key]['quantity'] += $qty;
                continue;
            }

            $cart[$key] = [
                'id' => $product->id,
                'name' => $product->name,
                'price' => $price,
                'old_price' => $product->old_price ? (float) $product->old_price : null,
                'image' => $catalog['image'],
                'category' => $catalog['category'],
                'size' => $size,
                'color' => $color,
                'dupatta' => $withDupatta,
                'quantity' => $qty,
            ];
        }

        session(['cart' => $cart]);
    }

    public function items()
    {
        return response()->json(['items' => $this->resolvedCart()]);
    }

    /**
     * Save the current cart (with the visitor's email) so an abandoned-cart
     * reminder can be sent later. Idempotent per session; updates last activity.
     */
    public function save(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email|max:190',
            'items' => 'nullable|array',
            'items.*.id' => 'required|integer',
            'items.*.quantity' => 'nullable|integer|min:1',
            'items.*.size' => 'nullable|string',
            'items.*.color' => 'nullable|string',
        ]);

        $items = $data['items'] ?? [];
        if (!empty($items)) {
            $this->replaceCartFromItems($items);
        }

        $cartItems = $this->resolvedCart();
        if (empty($cartItems)) {
            return response()->json([
                'success' => false,
                'message' => 'Your cart is empty. Add items before saving.',
            ], 422);
        }

        $record = $this->updateOrCreateCartRecord($data['email'], $cartItems);

        return response()->json([
            'success' => true,
            'message' => 'Your cart is saved! We\'ll remind you if you forget it.',
            'cart_id' => $record->id,
        ]);
    }

    /**
     * Upsert the persistent cart record used by the abandoned-cart reminder.
     */
    public function updateOrCreateCartRecord(string $email, array $cartItems): Cart
    {
        $sessionId = session()->getId();
        $userId = auth()->id();

        $record = Cart::query()
            ->active()
            ->where(function ($q) use ($userId, $sessionId) {
                if ($userId) {
                    $q->where('user_id', $userId);
                }
                if ($sessionId) {
                    $q->orWhere('session_id', $sessionId);
                }
            })
            ->latest()
            ->first();

        $subtotal = 0;
        foreach ($cartItems as $item) {
            $subtotal += ((float) ($item['price'] ?? 0)) * ((int) ($item['quantity'] ?? 1));
        }

        if ($record) {
            $record->update([
                'email' => $email,
                'items' => $cartItems,
                'subtotal' => $subtotal,
                'last_activity_at' => now(),
            ]);

            return $record;
        }

        return Cart::create([
            'session_id' => $sessionId,
            'user_id' => $userId,
            'email' => $email,
            'items' => $cartItems,
            'subtotal' => $subtotal,
            'status' => Cart::STATUS_ACTIVE,
            'last_activity_at' => now(),
            'reminder_count' => 0,
        ]);
    }

    public function resolvedCart(): array
    {
        $cart = array_values(session()->get('cart', []));
        $visible = [];

        $pricingService = app(\App\Services\PricingService::class);
        $fridayActive = $pricingService->isFridayDealActive();

        // Count non-short-kurtis to determine eligibility
        $nonShortCount = 0;
        foreach ($cart as $item) {
            $product = Product::query()->with('subcategory')->find($item['id'] ?? 0);
            if ($product && !$pricingService->isShortKurtiProduct($product)) {
                $nonShortCount += (int) ($item['quantity'] ?? 1);
            }
        }
        $eligibleForFridayDeal = $fridayActive && ($nonShortCount >= 2);
        $fridayDealPieceApplied = false;

        foreach ($cart as $item) {
            $product = Product::query()->with(['images', 'category', 'subcategory'])->find($item['id']);
            // Product::query() applies the visibility scope: hidden products
            // return null, so the line is dropped from the bag and the session.
            if (!$product) {
                continue;
            }

            $dup = filter_var($item['dupatta'] ?? true, FILTER_VALIDATE_BOOLEAN);
            $origPrice = $dup ? (float) $product->price : $product->withoutDupattaPrice();
            $qty = (int) ($item['quantity'] ?? 1);
            $isShort = $pricingService->isShortKurtiProduct($product);

            $item['dupatta'] = $dup;
            $item['is_short_kurti'] = $isShort;
            $item['original_price'] = $origPrice;
            $item['old_price'] = $product->old_price ? (float) $product->old_price : null;
            $item['image'] = $product->image_url;
            $item['name'] = $product->name;

            // Apply Friday deal for 1st piece of short kurti
            if ($eligibleForFridayDeal && $isShort && !$fridayDealPieceApplied && $origPrice > \App\Services\PricingService::FRIDAY_SHORT_KURTI_PRICE) {
                $fridayDealPieceApplied = true;
                $item['friday_deal_applied'] = true;
                // If qty == 1, unit price is 500
                // If qty > 1, average unit price or display deal note
                $item['price'] = \App\Services\PricingService::FRIDAY_SHORT_KURTI_PRICE;
                $item['friday_deal_note'] = 'Special Offer: 1st piece ₹500';
                $item['line_total'] = \App\Services\PricingService::FRIDAY_SHORT_KURTI_PRICE + ($origPrice * ($qty - 1));
            } else {
                $item['friday_deal_applied'] = false;
                $item['price'] = $origPrice;
                $item['line_total'] = $origPrice * $qty;
            }

            $visible[] = $item;
        }

        // Persist the cleanup so hidden items don't linger in the session.
        if (count($visible) !== count($cart)) {
            session(['cart' => array_values($visible)]);
        }

        return $visible;
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'index' => 'required',
            'quantity' => 'required|integer|min:0',
        ]);

        $cart = session()->get('cart', []);
        $keys = array_keys($cart);
        $index = (int) $data['index'];

        if (!isset($keys[$index])) {
            return response()->json(['success' => false, 'message' => 'Item not found'], 404);
        }

        $key = $keys[$index];
        if ($data['quantity'] <= 0) {
            $removed = $cart[$key] ?? null;
            unset($cart[$key]);
            if (is_array($removed) && !empty($removed['id'])) {
                ActivityTracker::track(CustomerActivity::CART_REMOVED, (int) $removed['id'], [
                    'size' => $removed['size'] ?? null,
                    'color' => $removed['color'] ?? null,
                    'quantity' => $removed['quantity'] ?? null,
                ]);
            }
        } else {
            $cart[$key]['quantity'] = $data['quantity'];
        }

        session(['cart' => $cart]);

        return response()->json(['success' => true, 'cart' => array_values($cart)]);
    }

    public function remove(Request $request)
    {
        $index = (int) $request->input('index');
        $cart = session()->get('cart', []);
        $keys = array_keys($cart);

        if (isset($keys[$index])) {
            $removed = $cart[$keys[$index]] ?? null;
            unset($cart[$keys[$index]]);
            session(['cart' => $cart]);
            if (is_array($removed) && !empty($removed['id'])) {
                ActivityTracker::track(CustomerActivity::CART_REMOVED, (int) $removed['id'], [
                    'size' => $removed['size'] ?? null,
                    'color' => $removed['color'] ?? null,
                    'quantity' => $removed['quantity'] ?? null,
                ]);
            }
        }

        return response()->json(['success' => true, 'cart' => array_values($cart)]);
    }

    public function applyCoupon(Request $request)
    {
        $code = strtoupper(trim((string) $request->input('code')));
        $subtotal = (float) $request->input('subtotal', 0);

        $coupon = Coupon::query()->where('code', $code)->first();

        if (!$coupon) {
            return response()->json([
                'success' => false,
                'message' => 'தவறான கூப்பன் குறியீடு (Invalid coupon code). Try FIRSTORDER, ZYRA300 or ZYRA500.',
            ], 422);
        }

        if ($coupon->code === 'FIRSTORDER' && !$coupon->isValidFor($subtotal, Auth::id())) {
            if (Auth::id() && \App\Models\Order::where('user_id', Auth::id())->exists()) {
                return response()->json([
                    'success' => false,
                    'message' => 'மன்னிக்குக! FIRSTORDER கூப்பன் உங்கள் முதல் ஆர்டருக்கு மட்டுமே செல்லும். நீங்கள் ஏற்கனவே ஆர்டர் செய்துள்ளீர்கள்.',
                ], 422);
            }
            if (!Auth::id()) {
                return response()->json([
                    'success' => false,
                    'message' => 'FIRSTORDER கூப்பனைப் பயன்படுத்த தயவுசெய்து லாகின் செய்யவும் (Please login to apply FIRSTORDER).',
                ], 422);
            }
            return response()->json([
                'success' => false,
                'message' => 'FIRSTORDER கூப்பன் முதல் ஆர்டருக்கு மட்டுமே செல்லும் (Valid for first order only).',
            ], 422);
        }

        if ($coupon->hasBeenUsedBy(Auth::id())) {
            return response()->json([
                'success' => false,
                'message' => 'மன்னிக்குக! "' . $coupon->code . '" கூப்பனை நீங்கள் ஏற்கனவே பயன்படுத்திவிட்டீர்கள் (Each coupon is single-use).',
            ], 422);
        }

        if (!$coupon->meetsBeforePurchaseRequirement(Auth::id())) {
            $required = number_format((float) $coupon->before_purchase_amount);
            return response()->json([
                'success' => false,
                'message' => 'மன்னிக்குக! "' . $coupon->code . '" கூப்பன் முந்தைய டெலிவரி செய்யப்பட்ட ஆர்டர் குறைந்தபட்சம் ₹' . $required . ' இருந்தால்தான் பொருந்தும்.',
            ], 422);
        }

        if (!$coupon->isValidFor($subtotal, Auth::id())) {
            return response()->json([
                'success' => false,
                'message' => 'மன்னிக்குக! இந்த கூப்பன் உங்கள் தற்போதைய ஆர்டருக்கு பொருந்தாது (Coupon not applicable for this order).',
            ], 422);
        }

        $discount = $coupon->calculateDiscount($subtotal);
        session(['coupon' => [
            'code' => $coupon->code,
            'discount' => (float) $coupon->discount_value,
            'type' => $coupon->discount_type,
            'label' => $coupon->label,
            'amount' => $discount,
        ]]);

        return response()->json([
            'success' => true,
            'message' => 'Coupon "' . $coupon->code . '" applied successfully!',
            'coupon' => [
                'code' => $coupon->code,
                'discount' => (float) $coupon->discount_value,
                'type' => $coupon->discount_type,
                'label' => $coupon->label,
                'amount' => $discount,
            ],
        ]);
    }

    public function removeCoupon()
    {
        session()->forget('coupon');

        return response()->json(['success' => true, 'message' => 'Coupon removed']);
    }
}
