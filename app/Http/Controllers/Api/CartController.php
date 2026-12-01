<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\Coupon;
use App\Models\Product;
use App\Services\PricingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class CartController extends Controller
{
    /**
     * Get current cart items and totals.
     */
    public function index(Request $request): JsonResponse
    {
        $cartRecord = $this->resolveCartRecord($request);
        $items = $this->resolveItemsWithLiveProducts($cartRecord->items ?? []);

        $couponCode = $request->input('coupon_code') ?: $this->getCartCoupon($cartRecord);
        $pricing = $this->calculateTotals($items, $couponCode, Auth::id());

        return response()->json([
            'success' => true,
            'items' => array_values($items),
            'count' => array_sum(array_column($items, 'quantity')),
            'subtotal' => $pricing['subtotal'],
            'discount' => $pricing['discount'],
            'coupon_code' => $pricing['coupon_code'],
            'friday_deal' => $pricing['friday_deal'],
            'coupon_at_checkout_only' => true,
            'shipping' => $pricing['shipping'],
            'total' => $pricing['total'],
        ]);
    }

    /**
     * Add item to cart.
     */
    public function add(Request $request): JsonResponse
    {
        $data = $request->validate([
            'product_id' => 'required|integer|exists:products,id',
            'size' => 'nullable|string',
            'color' => 'nullable|string',
            'quantity' => 'nullable|integer|min:1',
            'dupatta' => 'nullable|boolean',
        ]);

        $product = Product::query()
            ->withoutGlobalScope(\App\Models\Scopes\ProductVisibleScope::class)
            ->with(['category', 'sizes', 'colors', 'images'])
            ->find($data['product_id']);

        if (!$product || !$product->is_visible) {
            return response()->json(['success' => false, 'message' => 'This product is no longer available.'], 422);
        }

        if (!$product->in_stock) {
            return response()->json(['success' => false, 'message' => 'This product is out of stock.'], 422);
        }

        $size = $data['size'] ?? ($product->sizes->first()?->name ?? 'M');
        $color = $data['color'] ?? ($product->colors->first()?->name ?? 'Standard');
        $qty = (int) ($data['quantity'] ?? 1);
        $withDupatta = filter_var($data['dupatta'] ?? true, FILTER_VALIDATE_BOOLEAN);

        $availableStock = $product->stockForSize($size);
        if ($availableStock <= 0) {
            return response()->json(['success' => false, 'message' => "Size {$size} is currently out of stock."], 422);
        }

        $cartRecord = $this->resolveCartRecord($request);
        $items = $cartRecord->items ?? [];

        $key = $product->id . '|' . $size . '|' . $color . '|' . ($withDupatta ? '1' : '0');
        $existingQty = isset($items[$key]) ? (int) $items[$key]['quantity'] : 0;

        if ($existingQty + $qty > $availableStock) {
            $left = max(0, $availableStock - $existingQty);
            return response()->json([
                'success' => false,
                'message' => $left <= 0
                    ? "Maximum available quantity for size {$size} reached."
                    : "Only {$left} unit(s) left in size {$size}.",
            ], 422);
        }

        $unitPrice = $withDupatta ? (float) $product->price : $product->withoutDupattaPrice();

        if (isset($items[$key])) {
            $items[$key]['quantity'] += $qty;
        } else {
            $items[$key] = [
                'key' => $key,
                'product_id' => $product->id,
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'price' => $unitPrice,
                'quantity' => $qty,
                'size' => $size,
                'color' => $color,
                'dupatta' => $withDupatta,
                'image' => $product->image_url,
            ];
        }

        $cartRecord->items = $items;
        $cartRecord->last_activity_at = now();
        $cartRecord->save();

        $resolved = $this->resolveItemsWithLiveProducts($items);
        $pricing = $this->calculateTotals($resolved, $this->getCartCoupon($cartRecord), Auth::id());

        return response()->json([
            'success' => true,
            'message' => 'Item added to cart.',
            'items' => array_values($resolved),
            'subtotal' => $pricing['subtotal'],
            'discount' => $pricing['discount'],
            'coupon_code' => $pricing['coupon_code'],
            'friday_deal' => $pricing['friday_deal'],
            'total' => $pricing['total'],
        ]);
    }

    /**
     * Update item quantity.
     */
    public function update(Request $request): JsonResponse
    {
        $request->validate([
            'key' => 'required|string',
            'quantity' => 'required|integer|min:0',
        ]);

        $key = $request->input('key');
        $qty = (int) $request->input('quantity');

        $cartRecord = $this->resolveCartRecord($request);
        $items = $cartRecord->items ?? [];

        if (!isset($items[$key])) {
            return response()->json(['success' => false, 'message' => 'Item not found in cart.'], 404);
        }

        if ($qty <= 0) {
            unset($items[$key]);
        } else {
            $item = $items[$key];
            $product = Product::query()->find($item['product_id'] ?? $item['id']);
            if ($product) {
                $available = $product->stockForSize($item['size'] ?? null);
                if ($qty > $available) {
                    return response()->json([
                        'success' => false,
                        'message' => "Only {$available} unit(s) available for this size.",
                    ], 422);
                }
            }
            $items[$key]['quantity'] = $qty;
        }

        $cartRecord->items = $items;
        $cartRecord->last_activity_at = now();
        $cartRecord->save();

        $resolved = $this->resolveItemsWithLiveProducts($items);
        $pricing = $this->calculateTotals($resolved, $this->getCartCoupon($cartRecord), Auth::id());

        return response()->json([
            'success' => true,
            'message' => 'Cart updated.',
            'items' => array_values($resolved),
            'subtotal' => $pricing['subtotal'],
            'discount' => $pricing['discount'],
            'coupon_code' => $pricing['coupon_code'],
            'friday_deal' => $pricing['friday_deal'],
            'total' => $pricing['total'],
        ]);
    }

    /**
     * Remove item from cart.
     */
    public function remove(Request $request): JsonResponse
    {
        $request->validate(['key' => 'required|string']);

        $key = $request->input('key');
        $cartRecord = $this->resolveCartRecord($request);
        $items = $cartRecord->items ?? [];

        if (isset($items[$key])) {
            unset($items[$key]);
            $cartRecord->items = $items;
            $cartRecord->save();
        }

        $resolved = $this->resolveItemsWithLiveProducts($items);
        $pricing = $this->calculateTotals($resolved, $this->getCartCoupon($cartRecord), Auth::id());

        return response()->json([
            'success' => true,
            'message' => 'Item removed from cart.',
            'items' => array_values($resolved),
            'subtotal' => $pricing['subtotal'],
            'discount' => $pricing['discount'],
            'coupon_code' => $pricing['coupon_code'],
            'friday_deal' => $pricing['friday_deal'],
            'total' => $pricing['total'],
        ]);
    }

    /**
     * Sync local cart from mobile app.
     */
    public function sync(Request $request): JsonResponse
    {
        $request->validate([
            'items' => 'required|array',
            'items.*.product_id' => 'required|integer',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.size' => 'nullable|string',
            'items.*.color' => 'nullable|string',
            'items.*.dupatta' => 'nullable|boolean',
        ]);

        $cartRecord = $this->resolveCartRecord($request);
        $syncedItems = [];

        foreach ($request->input('items') as $raw) {
            $product = Product::query()->with(['sizes', 'colors', 'images'])->find($raw['product_id']);
            if (!$product || !$product->is_visible || !$product->in_stock) {
                continue;
            }

            $size = $raw['size'] ?? ($product->sizes->first()?->name ?? 'M');
            $color = $raw['color'] ?? ($product->colors->first()?->name ?? 'Standard');
            $withDupatta = filter_var($raw['dupatta'] ?? true, FILTER_VALIDATE_BOOLEAN);
            $available = $product->stockForSize($size);

            if ($available <= 0) {
                continue;
            }

            $qty = min((int) $raw['quantity'], $available);
            $key = $product->id . '|' . $size . '|' . $color . '|' . ($withDupatta ? '1' : '0');
            $unitPrice = $withDupatta ? (float) $product->price : $product->withoutDupattaPrice();

            $syncedItems[$key] = [
                'key' => $key,
                'product_id' => $product->id,
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'price' => $unitPrice,
                'quantity' => $qty,
                'size' => $size,
                'color' => $color,
                'dupatta' => $withDupatta,
                'image' => $product->image_url,
            ];
        }

        $cartRecord->items = $syncedItems;
        $cartRecord->last_activity_at = now();
        $cartRecord->save();

        $resolved = $this->resolveItemsWithLiveProducts($syncedItems);
        $pricing = $this->calculateTotals($resolved, $this->getCartCoupon($cartRecord), Auth::id());

        return response()->json([
            'success' => true,
            'message' => 'Cart synchronized.',
            'items' => array_values($resolved),
            'subtotal' => $pricing['subtotal'],
            'discount' => $pricing['discount'],
            'coupon_code' => $pricing['coupon_code'],
            'friday_deal' => $pricing['friday_deal'],
            'total' => $pricing['total'],
        ]);
    }

    /**
     * Apply coupon code for mobile cart / checkout and persist on cart.
     */
    public function applyCoupon(Request $request): JsonResponse
    {
        $code = strtoupper(trim((string) $request->input('code')));
        if ($code === '') {
            return response()->json(['success' => false, 'message' => 'Please enter a coupon code.'], 422);
        }

        $cartRecord = $this->resolveCartRecord($request);
        $items = $this->resolveItemsWithLiveProducts($cartRecord->items ?? []);
        if (empty($items)) {
            return response()->json(['success' => false, 'message' => 'Your bag is empty.'], 422);
        }

        $coupon = Coupon::query()->where('code', $code)->first();
        if (!$coupon) {
            return response()->json(['success' => false, 'message' => 'Invalid coupon code.'], 422);
        }

        $pricingService = app(PricingService::class);
        $user = Auth::user();
        $base = $pricingService->breakdownItems(array_values($items), null, $user?->id, $user?->email, $user?->phone_number);

        if (!$coupon->isValidFor($base['subtotal'], $user?->id, $user?->email, $user?->phone_number)) {
            return response()->json([
                'success' => false,
                'message' => $pricingService->couponInvalidMessage($coupon, $base['subtotal'], $user?->id, $user?->email, $user?->phone_number),
            ], 422);
        }

        $pricing = $pricingService->breakdownItems(array_values($items), $code, $user?->id, $user?->email, $user?->phone_number);
        $this->setCartCoupon($cartRecord, $coupon->code);

        return response()->json([
            'success' => true,
            'message' => "Coupon \"{$coupon->code}\" applied successfully!",
            'coupon' => [
                'code' => $coupon->code,
                'discount' => (float) $pricing['discount'],
                'discount_type' => $coupon->discount_type,
                'type' => $coupon->discount_type,
                'label' => $coupon->label,
            ],
            'subtotal' => $pricing['subtotal'],
            'discount' => $pricing['discount'],
            'friday_deal' => $pricing['friday_deal'],
            'total' => $pricing['total'],
        ]);
    }

    /**
     * Remove persisted coupon from cart.
     */
    public function removeCoupon(Request $request): JsonResponse
    {
        $cartRecord = $this->resolveCartRecord($request);
        $this->setCartCoupon($cartRecord, null);

        $items = $this->resolveItemsWithLiveProducts($cartRecord->items ?? []);
        $pricing = $this->calculateTotals($items, null, Auth::id());

        return response()->json([
            'success' => true,
            'message' => 'Coupon removed.',
            'subtotal' => $pricing['subtotal'],
            'discount' => $pricing['discount'],
            'coupon_code' => null,
            'friday_deal' => $pricing['friday_deal'],
            'total' => $pricing['total'],
        ]);
    }

    /**
     * Resolve cart DB record for user or device session.
     */
    protected function resolveCartRecord(Request $request): Cart
    {
        $user = Auth::user();
        $deviceId = $request->header('X-Device-ID') ?: $request->input('device_id') ?: session()->getId();

        if ($user) {
            $cart = Cart::query()->where('user_id', $user->id)->where('status', Cart::STATUS_ACTIVE)->first();
            if (!$cart) {
                $cart = Cart::create([
                    'user_id' => $user->id,
                    'email' => $user->email,
                    'phone' => $user->phone_number,
                    'session_id' => $deviceId,
                    'status' => Cart::STATUS_ACTIVE,
                    'items' => [],
                    'last_activity_at' => now(),
                ]);
            }
            return $cart;
        }

        $cart = Cart::query()->where('session_id', $deviceId)->where('status', Cart::STATUS_ACTIVE)->first();
        if (!$cart) {
            $cart = Cart::create([
                'session_id' => $deviceId,
                'status' => Cart::STATUS_ACTIVE,
                'items' => [],
                'last_activity_at' => now(),
            ]);
        }
        return $cart;
    }

    /**
     * Refresh prices & details against database to prevent stale client tampering.
     */
    protected function resolveItemsWithLiveProducts(array $items): array
    {
        $resolved = [];
        foreach ($items as $k => $item) {
            $productId = $item['product_id'] ?? $item['id'] ?? 0;
            $product = Product::query()->with(['sizes', 'images'])->find($productId);
            if (!$product || !$product->is_visible) {
                continue;
            }

            $size = $item['size'] ?? null;
            $color = $item['color'] ?? 'Standard';
            $withDupatta = filter_var($item['dupatta'] ?? true, FILTER_VALIDATE_BOOLEAN);
            $price = $withDupatta ? (float) $product->price : $product->withoutDupattaPrice();

            $resolved[$k] = [
                'key' => $k,
                'product_id' => $product->id,
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'price' => $price,
                'quantity' => (int) ($item['quantity'] ?? 1),
                'size' => $size,
                'color' => $color,
                'dupatta' => $withDupatta,
                'image' => $product->image_url,
                'stock' => $product->stockForSize($size),
            ];
        }
        return $resolved;
    }

    protected function calculateTotals(array $items, ?string $couponCode, ?int $userId): array
    {
        if (empty($items)) {
            return [
                'subtotal' => 0.0,
                'discount' => 0.0,
                'coupon_code' => null,
                'friday_deal' => [
                    'is_active_day' => true,
                    'is_eligible' => false,
                    'non_short_kurti_count' => 0,
                    'short_kurti_count' => 0,
                    'discount_amount' => 0.0,
                    'unlocked' => false,
                ],
                'shipping' => 0.0,
                'total' => 0.0,
            ];
        }

        $user = Auth::user();
        $breakdown = app(PricingService::class)->breakdownItems(
            array_values($items),
            $couponCode,
            $userId,
            $user?->email,
            $user?->phone_number
        );

        return [
            'subtotal' => $breakdown['subtotal'],
            'discount' => $breakdown['discount'],
            'coupon_code' => $breakdown['coupon_code'],
            'friday_deal' => $breakdown['friday_deal'],
            'shipping' => 0.0,
            'total' => $breakdown['total'],
        ];
    }

    protected function getCartCoupon(Cart $cart): ?string
    {
        return Cache::get("api_cart_coupon_{$cart->id}");
    }

    protected function setCartCoupon(Cart $cart, ?string $code): void
    {
        $key = "api_cart_coupon_{$cart->id}";
        if ($code) {
            Cache::put($key, strtoupper(trim($code)), now()->addDays(7));
        } else {
            Cache::forget($key);
        }
    }
}
