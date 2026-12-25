<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Coupon;
use App\Models\CustomerActivity;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\RazorpayTransaction;
use App\Services\ActivityTracker;
use App\Services\PricingService;
use App\Services\RazorpayService;
use App\Services\ShiprocketService;
use App\Support\MetaConversionsApi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CheckoutController extends Controller
{
    protected const ONLINE_METHODS = ['upi', 'card', 'netbanking'];

    public function index()
    {
        if (!Auth::check()) {
            return redirect()->route('login')->with('message', 'Please login to proceed to checkout.');
        }

        $user = Auth::user();
        $latestOrder = Order::where('user_id', $user->id)->latest()->first();

        $nameParts = explode(' ', trim($user->name));
        $firstName = $nameParts[0] ?? '';
        $lastName = count($nameParts) > 1 ? implode(' ', array_slice($nameParts, 1)) : '';

        $customer = [
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $user->email,
            'phone' => $user->phone_number ?? $latestOrder?->customer_phone ?? '',
            'address' => $user->address ?? $latestOrder?->shipping_address ?? '',
            'apartment' => $user->nearby_area ?? '',
            'city' => $user->district ?? $latestOrder?->city ?? '',
            'state' => $user->state ?? $latestOrder?->state ?? '',
            'pincode' => $user->pincode ?? $latestOrder?->pincode ?? '',
        ];

        $cartItems = (new CartController())->resolvedCart();
        $cartSubtotal = 0;
        foreach ($cartItems as $item) {
            $cartSubtotal += ((float) ($item['price'] ?? 0)) * ((int) ($item['quantity'] ?? 1));
        }
        $cartShipping = 0;

        // Track the cart against the shopper's account email so we can send an
        // abandoned-cart reminder if they leave before completing the purchase.
        if (!empty($cartItems) && !empty($user->email)) {
            try {
                (new CartController())->updateOrCreateCartRecord($user->email, $cartItems);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Checkout cart tracking failed', ['error' => $e->getMessage()]);
            }
        }

        $sessionCoupon = session('coupon');
        $couponCode = is_array($sessionCoupon) ? ($sessionCoupon['code'] ?? null) : (is_string($sessionCoupon) ? $sessionCoupon : null);
        $pricing = app(PricingService::class)->breakdown($couponCode, $user->id, $user->email, $user->phone_number);

        $appliedCoupon = null;
        if (!empty($pricing['coupon_code'])) {
            $appliedCoupon = [
                'code' => $pricing['coupon_code'],
                'discount' => (float) $pricing['discount'],
                'label' => $pricing['coupon']?->label ?? $pricing['coupon_code'],
            ];
        } elseif (!empty($couponCode)) {
            session()->forget('coupon');
        }

        $hasOrders = Order::where('user_id', $user->id)->exists();

        if (!empty($cartItems)) {
            ActivityTracker::trackMany(CustomerActivity::CHECKOUT_STARTED, array_map(fn ($item) => [
                'product_id' => $item['id'] ?? 0,
                'size' => $item['size'] ?? null,
                'color' => $item['color'] ?? null,
                'quantity' => $item['quantity'] ?? 1,
            ], $cartItems));
        }

        return view('checkout', [
            'user' => $user,
            'customer' => $customer,
            'cartItems' => $cartItems,
            'cartSubtotal' => $pricing['subtotal'] ?? $cartSubtotal,
            'cartShipping' => $cartShipping,
            'cartDiscount' => (float) ($pricing['discount'] ?? 0),
            'cartTotal' => $pricing['total'],
            'appliedCoupon' => $appliedCoupon,
            'hasOrders' => $hasOrders,
            'isFirstOrderEligible' => !$hasOrders,
            'razorpayKey' => app(RazorpayService::class)->keyId(),
        ]);
    }

    public function placeOrder(Request $request)
    {
        $data = $this->validatedOrderData($request);

        // Reject a coupon that is no longer redeemable (already used by this
        // customer, expired, below minimum, …) before any payment starts, so
        // the shopper never silently pays full price while believing the
        // discount still applies.
        $postedCode = strtoupper(trim((string) ($data['coupon_code'] ?? '')));
        if ($postedCode !== '') {
            $probe = app(PricingService::class)->breakdown($postedCode, Auth::id());
            if ($probe['coupon_code'] === null) {
                $coupon = Coupon::query()->where('code', $postedCode)->first();
                $message = $coupon && $coupon->hasBeenUsedBy(Auth::id())
                    ? 'You have already used "' . $postedCode . '". Each coupon code can be used only once per customer.'
                    : 'The coupon "' . $postedCode . '" cannot be applied to this order. Remove it and try again.';

                return response()->json(['success' => false, 'message' => $message], 422);
            }
        }

        $paymentMethod = $data['payment_method'];

        // Online payments: create a Razorpay order and defer DB order creation until payment is verified.
        if (in_array($paymentMethod, self::ONLINE_METHODS, true)) {
            return $this->initiateOnlinePayment($data);
        }

        // Cash on Delivery: create the order directly.
        $order = $this->createDatabaseOrder($data, [], $request->input('notes'));
        session()->put('recent_placed_order', $order->order_number);

        // Meta Conversions API – server side Purchase (deduplicated with the
        // pixel on the success page via a shared event id).
        MetaConversionsApi::purchase($request, $order);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'requires_payment' => false,
                'order_number' => $order->order_number,
                'redirect' => route('order.success', $order->order_number),
            ]);
        }

        return redirect()->route('order.success', $order->order_number);
    }

    public function verifyPayment(Request $request)
    {
        $data = $request->validate([
            'razorpay_order_id' => 'required|string',
            'razorpay_payment_id' => 'required|string',
            'razorpay_signature' => 'required|string',
        ]);

        $pending = session()->get('zyra_pending_order');
        if (!$pending || ($pending['_rzp_order_id'] ?? null) !== $data['razorpay_order_id']) {
            return response()->json([
                'success' => false,
                'message' => 'Payment session expired. Please try again.',
            ], 422);
        }

        $razorpay = app(RazorpayService::class);

        if (!$razorpay->verifySignature($data)) {
            $this->sendPaymentFailedMail($pending ?? []);
            return response()->json([
                'success' => false,
                'message' => 'Payment verification failed. Your order was not placed.',
            ], 422);
        }

        try {
            $payment = $razorpay->fetchPayment($data['razorpay_payment_id']);
        } catch (\Throwable $e) {
            $this->sendPaymentFailedMail($pending ?? []);
            return response()->json([
                'success' => false,
                'message' => 'We could not confirm the payment with Razorpay. Please try again.',
            ], 422);
        }

        $expectedAmount = (int) round((float) ($pending['_total'] ?? 0) * 100);
        if (($payment['order_id'] ?? null) !== $data['razorpay_order_id']) {
            $this->sendPaymentFailedMail($pending ?? []);
            return response()->json([
                'success' => false,
                'message' => 'Payment does not belong to this order.',
            ], 422);
        }

        if ((int) ($payment['amount'] ?? 0) !== $expectedAmount) {
            $this->sendPaymentFailedMail($pending ?? []);
            return response()->json([
                'success' => false,
                'message' => 'Payment amount mismatch. Please contact support.',
            ], 422);
        }

        if (($payment['status'] ?? null) === 'authorized') {
            try {
                $payment = $razorpay->capturePayment($data['razorpay_payment_id'], $expectedAmount);
            } catch (\Throwable $e) {
                $this->sendPaymentFailedMail($pending ?? []);
                return response()->json([
                    'success' => false,
                    'message' => 'Payment was authorized but could not be captured. Please try again.',
                ], 422);
            }
        }

        if (($payment['status'] ?? null) !== 'captured') {
            $this->sendPaymentFailedMail($pending ?? []);
            return response()->json([
                'success' => false,
                'message' => 'Payment is not captured yet. Please complete the payment or try again.',
            ], 422);
        }

        try {
            $order = $this->createDatabaseOrder($pending, [
                'razorpay_order_id' => $data['razorpay_order_id'],
                'razorpay_payment_id' => $data['razorpay_payment_id'],
                'razorpay_signature' => $data['razorpay_signature'],
                'razorpay_amount' => $expectedAmount,
                'razorpay_status' => $payment['status'] ?? 'captured',
                'payment_status' => 'paid',
            ]);

            try {
                RazorpayTransaction::where('razorpay_order_id', $data['razorpay_order_id'])
                    ->update([
                        'order_id' => $order->id,
                        'razorpay_payment_id' => $data['razorpay_payment_id'],
                        'razorpay_signature' => $data['razorpay_signature'],
                        'status' => $payment['status'] ?? 'captured',
                        'method' => $payment['method'] ?? null,
                        'fee' => $payment['fee'] ?? null,
                        'tax' => $payment['tax'] ?? null,
                        'raw_response' => $payment,
                    ]);
            } catch (\Throwable $e) {
                Log::warning('RazorpayTransaction update warning: ' . $e->getMessage());
            }

            // Meta Conversions API – server side Purchase (Razorpay path).
            MetaConversionsApi::purchase($request, $order);

            session()->forget('zyra_pending_order');
            session()->put('recent_placed_order', $order->order_number);

            return response()->json([
                'success' => true,
                'order_number' => $order->order_number,
                'redirect' => route('order.success', $order->order_number),
            ]);
        } catch (\Throwable $e) {
            // Guard: Check if the order was actually created in the DB despite any background exception.
            $existingOrder = Order::where('razorpay_order_id', $data['razorpay_order_id'])->first();
            if ($existingOrder) {
                session()->forget(['cart', 'coupon', 'zyra_pending_order']);
                MetaConversionsApi::purchase($request, $existingOrder);
                return response()->json([
                    'success' => true,
                    'order_number' => $existingOrder->order_number,
                    'redirect' => route('order.success', $existingOrder->order_number),
                ]);
            }

            // The money was captured but the order could not be created. Never leave the
            // paid-for item sitting on the cart page, and flag the payment for a refund/review.
            Log::error('Order creation failed after payment capture', [
                'razorpay_order_id' => $data['razorpay_order_id'],
                'error' => $e->getMessage(),
            ]);

            try {
                RazorpayTransaction::where('razorpay_order_id', $data['razorpay_order_id'])
                    ->update([
                        'razorpay_payment_id' => $data['razorpay_payment_id'],
                        'razorpay_signature' => $data['razorpay_signature'],
                        'status' => 'needs_review',
                        'raw_response' => $payment,
                    ]);
            } catch (\Throwable $ignored) {}

            $this->sendPaymentFailedMail($pending);

            session()->forget(['cart', 'coupon', 'zyra_pending_order']);

            return response()->json([
                'success' => false,
                'payment_received' => true,
                'message' => 'Your payment was received but the order could not be created. A refund will be issued. Please contact support.',
            ], 422);
        }
    }

    /**
     * Validate the shared order payload.
     */
    protected function validatedOrderData(Request $request): array
    {
        return $request->validate([
            'first_name' => 'required|string|max:100',
            'last_name' => 'nullable|string|max:100',
            'email' => 'required|email',
            'phone' => 'required|string|max:20',
            'address' => 'required|string|max:500',
            'apartment' => 'nullable|string|max:200',
            'city' => 'required|string|max:100',
            'state' => 'required|string|max:100',
            'pincode' => 'required|string|max:10',
            'payment_method' => 'required|in:cod,upi,card,netbanking',
            'items' => 'nullable|array',
            'items.*.id' => 'required_with:items|integer',
            'items.*.quantity' => 'nullable|integer|min:1',
            'items.*.size' => 'nullable|string',
            'items.*.color' => 'nullable|string',
            'items.*.dupatta' => 'nullable|boolean',
            'coupon_code' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);
    }

    /**
     * Create a Razorpay order, store the pending payload in the session, and return the widget config.
     */
    protected function initiateOnlinePayment(array $data)
    {
        $totals = $this->calculateTotals($data);

        if ($totals['total'] <= 0) {
            return response()->json([
                'success' => false,
                'message' => 'Order total must be greater than zero.',
            ], 422);
        }

        $this->assertStockAvailable($data);

        $razorpay = app(RazorpayService::class);

        $authUser = Auth::user();
        $prefillEmail = trim((string) ($authUser?->email ?: $data['email']));
        $rawPhone = (string) ($authUser?->phone_number ?: $data['phone']);
        $phoneDigits = preg_replace('/\D+/', '', $rawPhone) ?? '';
        if (strlen($phoneDigits) === 12 && str_starts_with($phoneDigits, '91')) {
            $phoneDigits = substr($phoneDigits, 2);
        } elseif (strlen($phoneDigits) > 10) {
            $phoneDigits = substr($phoneDigits, -10);
        }
        $prefillContact = strlen($phoneDigits) === 10 ? '+91' . $phoneDigits : trim($rawPhone);

        try {
            $paymentOrder = $razorpay->createOrder($totals['total'], $totals['receipt'], [
                'user_email' => $prefillEmail,
                'user_phone' => $prefillContact,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Razorpay order creation failed', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'The payment gateway is unreachable. Please try again in a moment.',
            ], 502);
        }

        session()->put('zyra_pending_order', array_merge($data, [
            '_rzp_order_id' => $paymentOrder['id'],
            '_total' => $totals['total'],
        ]));

        RazorpayTransaction::create([
            'razorpay_order_id' => $paymentOrder['id'],
            'amount' => (int) round($totals['total'] * 100),
            'currency' => $razorpay->currency(),
            'status' => 'created',
            'raw_response' => $paymentOrder,
        ]);

        $amountPaise = (int) round($totals['total'] * 100);

        return response()->json([
            'success' => true,
            'requires_payment' => true,
            'razorpay' => [
                'key_id' => $razorpay->keyId(),
                'order_id' => $paymentOrder['id'],
                'amount' => $amountPaise,
                'currency' => $razorpay->currency(),
                'name' => 'ZYRA Fashion',
                'description' => 'Payment for order ' . $totals['receipt'],
                'remember_customer' => false,
                'prefill' => [
                    'name' => trim($data['first_name'] . ' ' . ($data['last_name'] ?? '')),
                    'email' => $prefillEmail,
                    'contact' => $prefillContact,
                ],
                'readonly' => [
                    'email' => true,
                    'contact' => true,
                ],
                'theme' => ['color' => '#18181b'],
            ],
        ]);
    }

    /**
     * Refuse to create a payment order when any item can't be fulfilled, so the
     * customer is never charged for a product that is out of stock.
     */
    protected function assertStockAvailable(array $data): void
    {
        $cartItems = array_values(session()->get('cart', []));
        if (empty($cartItems) && !empty($data['items'])) {
            (new CartController())->replaceCartFromItems($data['items']);
            $cartItems = array_values(session()->get('cart', []));
        }

        // Aggregate total demanded quantity per product and size across cart variants
        $demanded = [];
        foreach ($cartItems as $item) {
            $prodId = (int) ($item['id'] ?? 0);
            $size = (string) ($item['size'] ?? '');
            $qty = max(1, (int) ($item['quantity'] ?? 1));
            $k = "{$prodId}:{$size}";
            $demanded[$k] = ($demanded[$k] ?? 0) + $qty;
        }

        foreach ($demanded as $key => $totalQty) {
            [$prodId, $size] = explode(':', $key, 2);
            $product = Product::query()
                ->withoutGlobalScope(\App\Models\Scopes\ProductVisibleScope::class)
                ->find($prodId);
            if (!$product) {
                continue;
            }
            if (!$product->is_visible) {
                $label = $product->name . ($size ? " (size {$size})" : '');
                abort(422, "{$label} is no longer available. Please remove it from your bag and try again.");
            }

            $available = $product->stockForSize($size ?: null);
            $label = $product->name . ($size ? " (size {$size})" : '');

            if ($available <= 0) {
                abort(422, "{$label} is out of stock. Please remove it from your bag and try again.");
            }
            if ($totalQty > $available) {
                abort(422, "Only {$available} unit(s) of {$label} are left in stock. You have {$totalQty} in your bag. Please reduce the quantity.");
            }
        }
    }

    /**
     * Compute subtotal, discount, GST and total for cart + coupon data.
     */
    protected function calculateTotals(array $data): array
    {
        $pricing = app(PricingService::class);

        // Ensure the session cart reflects any items posted from the browser.
        $cartItems = array_values(session()->get('cart', []));
        if (empty($cartItems) && !empty($data['items'])) {
            (new CartController())->replaceCartFromItems($data['items']);
        }

        $breakdown = $pricing->breakdown($data['coupon_code'] ?? '', Auth::id());

        return [
            'subtotal' => $breakdown['subtotal'],
            'discount' => $breakdown['discount'],
            'shipping' => 0,
            'gst' => $breakdown['gst'],
            'total' => $breakdown['total'],
            'coupon_code' => $breakdown['coupon_code'],
            'receipt' => $breakdown['receipt'],
        ];
    }

    /**
     * Persist the order and its line items, decrement stock, and clear the cart.
     */
    protected function createDatabaseOrder(array $data, array $razorpay = [], ?string $notes = null): Order
    {
        $order = DB::transaction(function () use ($data, $razorpay, $notes) {
            $cartItems = array_values(session()->get('cart', []));
            if (empty($cartItems) && !empty($data['items'])) {
                (new CartController())->replaceCartFromItems($data['items']);
                $cartItems = array_values(session()->get('cart', []));
            }

            $pricing = app(PricingService::class)->breakdown($data['coupon_code'] ?? '', Auth::id());
            $subtotal = $pricing['subtotal'];
            $discount = $pricing['discount'];
            $gst = $pricing['gst'];
            $total = $pricing['total'];
            $couponCode = $pricing['coupon_code'];
            $lineItems = $pricing['line_items'];

            if (!empty($couponCode)) {
                $coupon = Coupon::query()->where('code', $couponCode)->first();
                if ($coupon) {
                    $coupon->increment('used_count');
                }
            }

            $shipping = 0;

            $paymentMethod = $data['payment_method'];
            $orderNumber = $data['receipt'] ?? $data['_receipt'] ?? $pricing['receipt'] ?? Order::generateOrderNumber();
            $order = Order::create(array_merge([
                'order_number' => $orderNumber,
                'user_id' => Auth::id(),
                'customer_name' => trim($data['first_name'] . ' ' . ($data['last_name'] ?? '')),
                'customer_email' => $data['email'],
                'customer_phone' => $data['phone'],
                'shipping_address' => trim($data['address'] . (!empty($data['apartment']) ? ', ' . $data['apartment'] : '')),
                'city' => $data['city'],
                'state' => $data['state'],
                'pincode' => $data['pincode'],
                'payment_method' => $paymentMethod,
                'payment_status' => $razorpay['payment_status'] ?? ($paymentMethod === 'cod' ? 'pending' : 'paid'),
                'subtotal' => $subtotal,
                'discount' => $discount,
                'shipping_cost' => $shipping,
                'tax' => $gst,
                'total' => $total,
                'coupon_code' => $couponCode,
                'order_status' => 'Pending',
                'notes' => $notes ?? $data['notes'] ?? null,
            ], $razorpay));

            foreach ($lineItems as $line) {
                // Hard per-size stock guard with pessimistic row locking to prevent overselling
                $product = Product::withoutGlobalScopes()->where('id', $line['product']->id)->lockForUpdate()->first();
                if (!$product) {
                    abort(422, "Product \"{$line['product']->name}\" is no longer available.");
                }

                $sizeLabel = $line['size'] ?? 'selected size';
                $availableForSize = $product->stockForSize($line['size']);
                if ($availableForSize <= 0) {
                    abort(422, "Size {$sizeLabel} of \"{$product->name}\" is out of stock.");
                }
                if ($line['quantity'] > $availableForSize) {
                    abort(422, "Only {$availableForSize} unit(s) of \"{$product->name}\" are left in size {$sizeLabel}.");
                }

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'product_image' => $product->image,
                    'price' => $line['price'],
                    'quantity' => $line['quantity'],
                    'size' => $line['size'],
                    'color' => $line['color'],
                    'dupatta' => $line['dupatta'] ? 'With Dupatta' : 'Without Dupatta',
                    'total' => $line['total'],
                ]);

                $newStock = max(0, $product->stock_units - $line['quantity']);
                $product->update([
                    'stock_units' => $newStock,
                    'in_stock' => $newStock > 0,
                ]);

                $product->decrementSizeStock($line['size'], $line['quantity']);
            }

            ActivityTracker::trackMany(CustomerActivity::PURCHASED, $order->items()->get(['product_id', 'size', 'color', 'quantity'])->all());

            session()->forget(['cart', 'coupon']);

            // The cart has been converted into an order — stop reminding.
            Cart::query()
                ->where('user_id', Auth::id())
                ->active()
                ->update([
                    'status' => Cart::STATUS_CONVERTED,
                    'converted_at' => now(),
                ]);

            return $order;
        });

        // External integrations (Shiprocket & Email) run outside DB transaction
        // and are fully isolated so failures never disrupt order placement.
        try {
            $this->pushToShiprocket($order);
        } catch (\Throwable $e) {
            Log::warning('Shiprocket auto-push non-fatal error: ' . $e->getMessage());
        }

        try {
            $this->sendOrderConfirmation($order);
        } catch (\Throwable $e) {
            Log::warning('Order confirmation email non-fatal error: ' . $e->getMessage());
        }

        return $order;
    }

    /**
     * Email buyer confirmation and seller new-order notifications reliably. Never throws.
     */
    protected function sendOrderConfirmation(Order $order): void
    {
        try {
            \App\Services\OrderMailService::sendOrderNotifications($order);
        } catch (\Throwable $e) {
            Log::warning('sendOrderConfirmation outer exception: ' . $e->getMessage());
        }
    }

    /**
     * Email the customer when an online payment fails. Never throws.
     */
    protected function sendPaymentFailedMail(array $pending): void
    {
        try {
            $customerName = trim(($pending['first_name'] ?? '') . ' ' . ($pending['last_name'] ?? ''));
            $pending['_customer_name'] = $customerName;
            $pending['_email'] = $pending['email'];

            \Illuminate\Support\Facades\Mail::to($pending['email'])
                ->send(new \App\Mail\OrderFailedMail($pending));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Order failed email could not be sent', [
                'email' => $pending['email'] ?? null,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Auto-push a freshly created, paid order to Shiprocket (create order only — no
     * courier/AWB assignment; that is done from the Shiprocket dashboard).
     * Never throws — failures are logged and stored on the order so checkout is unaffected.
     */
    protected function pushToShiprocket(Order $order): void
    {
        try {
            $service = app(ShiprocketService::class);

            if (!config('shiprocket.auto_push', true) || !$service->isConfigured()) {
                return;
            }

            $result = $service->pushOrder($order);

            if (!($result['ok'] ?? false)) {
                $order->update([
                    'shipping_status' => 'Shiprocket Push Failed',
                ]);
            }
        } catch (\Throwable $e) {
            Log::error('Shiprocket auto-push failed', [
                'order' => $order->order_number,
                'error' => $e->getMessage(),
            ]);
        }
    }
}