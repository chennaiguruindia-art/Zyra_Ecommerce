<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\WishlistController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CouponController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\GlobalSettingController;
use App\Http\Controllers\InstagramController;
use App\Http\Controllers\SellerController;
use App\Http\Controllers\SellerAccountsController;
use App\Http\Controllers\QueryController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicStorageController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\ChatBotController;
use App\Http\Controllers\ActivityTrackController;
use App\Http\Controllers\ActivityAnalyticsController;
use App\Http\Controllers\StockManagementController;
use App\Http\Controllers\OrderHistoryController;
use App\Http\Controllers\RazorpayWebhookController;

Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
Route::get('/media/{path}', [PublicStorageController::class, 'show'])
    ->where('path', '.*')
    ->name('media.public');

Route::get('/storage/{path}', [PublicStorageController::class, 'show'])
    ->where('path', '.*')
    ->name('storage.public');

Route::get('/uploads/{path}', [PublicStorageController::class, 'show'])
    ->where('path', '.*')
    ->name('uploads.public');

Route::middleware('auth')->get('/dashboard', function () {
    $user = Auth::user();
    if ($user instanceof User && $user->isSeller()) {
        return redirect()->route('seller.dashboard');
    }
    return view('dashboard');
})->name('dashboard');

Route::prefix('seller')->name('seller.')->middleware(['auth', 'seller'])->group(function () {
    Route::get('/', [SellerController::class, 'dashboard'])->name('dashboard');
    Route::get('/products/add', [SellerController::class, 'addProduct'])->name('products.add');
    Route::get('/products', [SellerController::class, 'products'])->name('products');
    Route::get('/products/{id}/edit', [SellerController::class, 'editProduct'])->name('products.edit');
    Route::get('/sales', [SellerController::class, 'sales'])->name('sales');
    Route::get('/neworder', [SellerController::class, 'newOrders'])->name('orders.new');
    Route::get('/inventory', [SellerController::class, 'inventory'])->name('inventory');
    Route::get('/analytics', [SellerController::class, 'analytics'])->name('analytics');
    Route::get('/settings', [SellerController::class, 'settings'])->name('settings');

    Route::get('/api/products', [SellerController::class, 'apiProducts'])->name('api.products');
    Route::get('/api/orders', [SellerController::class, 'apiOrders'])->name('api.orders');
    Route::post('/products', [SellerController::class, 'storeProduct'])->name('products.store');
    Route::post('/products/{id}/update', [SellerController::class, 'updateProduct'])->name('products.update');
    Route::post('/products/{id}/delete', [SellerController::class, 'destroyProduct'])->name('products.destroy');
    Route::post('/products/{id}/inventory', [SellerController::class, 'updateInventory'])->name('products.inventory');
    Route::post('/products/{id}/restock', [SellerController::class, 'restockSizes'])->name('products.restock');
    Route::post('/products/{id}/visibility', [SellerController::class, 'toggleVisibility'])->name('products.visibility');
    Route::post('/orders/{id}/status', [SellerController::class, 'updateOrderStatus'])->name('orders.status');
    Route::post('/orders/{id}/tracking', [SellerController::class, 'updateOrderTracking'])->name('orders.tracking');
    Route::post('/orders/{id}/cancel', [SellerController::class, 'cancelOrder'])->name('orders.cancel');

    Route::get('/activity', [ActivityAnalyticsController::class, 'index'])->name('activity');
    Route::get('/activity/data', [ActivityAnalyticsController::class, 'data'])->name('activity.data');
    Route::get('/activity/export', [ActivityAnalyticsController::class, 'export'])->name('activity.export');

    Route::get('/stock-management', [StockManagementController::class, 'index'])->name('stock');
    Route::get('/stock-management/data', [StockManagementController::class, 'data'])->name('stock.data');
    Route::post('/stock-management/inward', [StockManagementController::class, 'storeInward'])->name('stock.inward');
    Route::get('/stock-management/export/excel', [StockManagementController::class, 'exportExcel'])->name('stock.export.excel');
    Route::get('/stock-management/export/pdf', [StockManagementController::class, 'exportPdf'])->name('stock.export.pdf');

    Route::get('/order-history', [OrderHistoryController::class, 'index'])->name('order.history');
    Route::get('/order-history/export/excel', [OrderHistoryController::class, 'exportExcel'])->name('order.history.export.excel');
    Route::get('/order-history/export/pdf', [OrderHistoryController::class, 'exportPdf'])->name('order.history.export.pdf');

    Route::get('/accounts', [SellerAccountsController::class, 'index'])->name('accounts');
    Route::get('/accounts/export', [SellerAccountsController::class, 'exportCsv'])->name('accounts.export');
});

Route::middleware(['auth', 'seller'])->group(function () {
    Route::get('/query', [QueryController::class, 'index'])->name('queries');
    Route::post('/query/{id}/status', [QueryController::class, 'updateStatus'])->name('queries.status');

    Route::get('/global_setting', [GlobalSettingController::class, 'index'])->name('global_setting');
    Route::get('/global_setting/analytics', [GlobalSettingController::class, 'analyticsSnapshot'])->name('global_setting.analytics');
    Route::post('/global_setting/toggle', [GlobalSettingController::class, 'toggle'])->name('global_setting.toggle');
    Route::post('/global_setting/coupons', [GlobalSettingController::class, 'storeCoupon'])->name('global_setting.coupons.store');
    Route::post('/global_setting/coupons/{id}/delete', [GlobalSettingController::class, 'destroyCoupon'])->name('global_setting.coupons.destroy');

    Route::get('/instagram', [InstagramController::class, 'index'])->name('instagram');
    Route::post('/instagram', [InstagramController::class, 'store'])->name('instagram.store');
    Route::delete('/instagram/{id}', [InstagramController::class, 'destroy'])->name('instagram.destroy');
});

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/catelog', [CatalogController::class, 'index'])->name('catalog');
Route::get('/catalog', fn () => redirect()->route('catalog'));
Route::get('/catalog.json', [CatalogController::class, 'json'])->name('catalog.json');
Route::get('/catalog.csv', [CatalogController::class, 'csv'])->name('catalog.csv');

Route::get('/shop', [ShopController::class, 'index'])->name('shop');
Route::get('/shop/filter', [ShopController::class, 'filter'])->name('shop.filter');
Route::get('/category/{category}', [ShopController::class, 'category'])->name('category');

Route::get('/tops', [ShopController::class, 'shortcut'])->defaults('slug', 'tops')->name('pages.tops');
Route::get('/leggings', [ShopController::class, 'shortcut'])->defaults('slug', 'leggings')->name('pages.leggings');
Route::get('/kurtis', [ShopController::class, 'shortcut'])->defaults('slug', 'kurtis')->name('pages.kurtis');
Route::get('/maxi', [ShopController::class, 'shortcut'])->defaults('slug', 'maxi')->name('pages.maxi');
Route::get('/festive-maxis', [ShopController::class, 'shortcut'])->defaults('slug', 'maxi')->name('pages.festive-maxis');
Route::get('/nightwear', [ShopController::class, 'shortcut'])->defaults('slug', 'nightwear')->name('pages.nightwear');
Route::get('/duppata', [ShopController::class, 'duppata'])->name('pages.duppata');

Route::get('/product/{id}', [ProductController::class, 'show'])->name('product.details');
Route::get('/product/{id}/quick-view', [ProductController::class, 'quickView'])->name('product.quick-view');

// Authenticated customer routes (Checkout placement only; cart & wishlist are public)
Route::middleware('auth')->group(function () {
    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout');
    Route::post('/checkout/place-order', [CheckoutController::class, 'placeOrder'])
        ->name('checkout.place-order')
        ->middleware('throttle:checkout');
    Route::post('/checkout/payment/verify', [CheckoutController::class, 'verifyPayment'])
        ->name('checkout.payment.verify')
        ->middleware('throttle:checkout');
    Route::post('/checkout/coupon/apply', [CouponController::class, 'apply'])->name('checkout.coupon.apply');
    Route::post('/checkout/coupon/remove', [CouponController::class, 'remove'])->name('checkout.coupon.remove');
});

Route::middleware('auth')->get('/my-orders', [OrderController::class, 'myOrders'])->name('my-orders');

Route::get('/wishlist', fn () => view('wishlist'))->name('wishlist');
Route::get('/cart', fn () => view('cart'))->name('cart');

Route::get('/wishlist/ids',    [WishlistController::class, 'ids'])->name('wishlist.ids');
Route::get('/wishlist/items', [WishlistController::class, 'items'])->name('wishlist.items');
Route::post('/wishlist/toggle', [WishlistController::class, 'toggle'])->name('wishlist.toggle');

Route::post('/cart/add', [CartController::class, 'add'])->name('cart.add');
Route::post('/cart/sync', [CartController::class, 'sync'])->name('cart.sync');
Route::post('/cart/save', [CartController::class, 'save'])->name('cart.save');
Route::get('/cart/items', [CartController::class, 'items'])->name('cart.items');
Route::post('/cart/update', [CartController::class, 'update'])->name('cart.update');
Route::post('/cart/remove', [CartController::class, 'remove'])->name('cart.remove');
Route::post('/cart/apply-coupon', [CartController::class, 'applyCoupon'])->name('cart.apply-coupon');
Route::post('/cart/remove-coupon', [CartController::class, 'removeCoupon'])->name('cart.remove-coupon');

Route::get('/order-success/{order_number}', [OrderController::class, 'success'])->name('order.success');

// Razorpay Webhooks (order.paid, payment.captured)
Route::post('/webhooks/razorpay', [RazorpayWebhookController::class, 'handle'])->name('webhooks.razorpay');

Route::get('/search', [SearchController::class, 'index'])->name('search');
Route::get('/search/live', [SearchController::class, 'live'])->name('search.live')->middleware('throttle:search');

// Anonymous shopping-analytics beacon (public, rate-limited: 60/min per IP)
Route::post('/track', [ActivityTrackController::class, 'store'])
    ->name('track.store')
    ->middleware('throttle:60,1');

// Rule-based shop assistant (public, rate-limited: 30 messages/min per IP)
Route::post('/chatbot/reply', [ChatBotController::class, 'reply'])
    ->name('chatbot.reply')
    ->middleware('throttle:30,1');

Route::get('/about', fn () => response()->view('about')->header('Cache-Control', 'public, max-age=3600'))->name('about');
Route::get('/contact', fn () => response()->view('contact')->header('Cache-Control', 'public, max-age=3600'))->name('contact');
Route::post('/contact', [QueryController::class, 'store'])->name('contact.submit');
Route::get('/faq', fn () => response()->view('faq')->header('Cache-Control', 'public, max-age=3600'))->name('faq');
Route::get('/privacy-policy', fn () => response()->view('privacy-policy')->header('Cache-Control', 'public, max-age=3600'))->name('privacy-policy');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});


Route::get('/run-migrations', function () {
\Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
return '<pre>' . \Illuminate\Support\Facades\Artisan::output() . '</pre>';
});

Route::get('/run-migrations-fresh-seed', function () {
    \Illuminate\Support\Facades\Artisan::call('migrate:fresh', [
        '--seed' => true,
        '--force' => true,
    ]);
    return '<pre>' . \Illuminate\Support\Facades\Artisan::output() . '</pre>';
});

Route::get('/run-seed', function () {
    \Illuminate\Support\Facades\Artisan::call('db:seed', [
        '--force' => true,
    ]);
    return '<pre>' . \Illuminate\Support\Facades\Artisan::output() . '</pre>';
});

// ──────────────────────────────────────────────────────────────────────────
// LIVE MAIL DIAGNOSTIC — visit https://zyralifestyle.in/zyra-mail-test
// Tests Gmail port 465, Gmail port 587, and SMTP2GO port 2525.
// ──────────────────────────────────────────────────────────────────────────
Route::get('/zyra-mail-test', function () {
    $log  = [];
    $to   = 'order@shopwithzyra.in';
    $user = config('mail.mailers.smtp.username', 'order@shopwithzyra.in');
    $pass = config('mail.mailers.smtp.password', '');

    $log[] = '⚙️  LIVE MAIL CONFIG:';
    $log[] = '  MAILER=' . config('mail.default');
    $log[] = '  HOST='   . config('mail.mailers.smtp.host');
    $log[] = '  PORT='   . config('mail.mailers.smtp.port');
    $log[] = '  SCHEME=' . (config('mail.mailers.smtp.scheme') ?: '(none)');
    $log[] = '  USER='   . $user;
    $log[] = '  FROM='   . config('mail.from.address');
    $log[] = '';

    // Raw TCP port-reachability check (no SMTP handshake)
    $canConnect = function (string $host, int $port, int $timeout = 5): bool {
        $fp = @fsockopen($host, $port, $errno, $errstr, $timeout);
        if ($fp) { fclose($fp); return true; }
        return false;
    };

    $log[] = '🌐 TCP CONNECTIVITY (can the server reach these ports?):';
    $log[] = '  mail.smtp2go.com:443  → ' . ($canConnect('mail.smtp2go.com', 443)   ? '✅ OPEN (Recommended)' : '❌ BLOCKED');
    $log[] = '  mail.smtp2go.com:80   → ' . ($canConnect('mail.smtp2go.com', 80)    ? '✅ OPEN' : '❌ BLOCKED');
    $log[] = '  mail.smtp2go.com:8025 → ' . ($canConnect('mail.smtp2go.com', 8025)  ? '✅ OPEN' : '❌ BLOCKED');
    $log[] = '  mail.smtp2go.com:2525 → ' . ($canConnect('mail.smtp2go.com', 2525)  ? '✅ OPEN' : '❌ BLOCKED by GoDaddy');
    $log[] = '  smtp.gmail.com:465    → ' . ($canConnect('smtp.gmail.com', 465)     ? '✅ OPEN' : '❌ BLOCKED by GoDaddy');
    $log[] = '  smtp.gmail.com:587    → ' . ($canConnect('smtp.gmail.com', 587)     ? '✅ OPEN' : '❌ BLOCKED by GoDaddy');
    $log[] = '';

    // Actual live send test
    $log[] = '✉️ ATTEMPTING LIVE SEND TEST:';
    try {
        $start = microtime(true);
        \Illuminate\Support\Facades\Mail::raw('ZYRA Live Email delivery test via SMTP2GO at ' . now(), function ($msg) use ($to) {
            $msg->to($to)
                ->subject('✅ ZYRA Order Email Test – Delivery Confirmed ' . now()->format('d M H:i:s'));
        });
        $log[] = '  ✅ SUCCESS! Email delivered in ' . round(microtime(true) - $start, 2) . 's';
        $log[] = '  📬 Check inbox at: ' . $to;
    } catch (\Throwable $e) {
        $log[] = '  ❌ FAILED: ' . $e->getMessage();
    }

    return '<pre style="font-family:monospace;font-size:14px;padding:24px;background:#0d1117;color:#c9d1d9;line-height:1.8">'
         . implode("\n", $log)
         . '</pre>';
});

// ──────────────────────────────────────────────────────────────────────────
// RESEND MISSED ORDER EMAILS — visits /zyra-resend-emails?secret=ZYRA2026
// Sends confirmation email for every existing order that never got one.
// ──────────────────────────────────────────────────────────────────────────
Route::get('/zyra-resend-emails', function (\Illuminate\Http\Request $request) {
    if ($request->query('secret') !== 'ZYRA2026') {
        abort(403);
    }

    $orders = \App\Models\Order::with('items')->latest()->get();
    $log    = [];
    $log[]  = '📧 Resending order confirmation emails for ' . $orders->count() . ' orders...';
    $log[]  = '';

    foreach ($orders as $order) {
        $log[] = "Order #{$order->order_number} → {$order->customer_email}";

        $send = function (string $to, \Illuminate\Mail\Mailable $mailable, string $label) use (&$log) {
            try {
                $start = microtime(true);
                \Illuminate\Support\Facades\Mail::mailer('smtp_ssl')->to($to)->send($mailable);
                $log[] = "  ✅ {$label} sent via smtp_ssl in " . round(microtime(true) - $start, 2) . 's';
            } catch (\Throwable $e) {
                $log[] = "  ⚠️  {$label} smtp_ssl failed: " . $e->getMessage();
                try {
                    $start = microtime(true);
                    \Illuminate\Support\Facades\Mail::to($to)->send($mailable);
                    $log[] = "  ✅ {$label} sent via smtp-587 in " . round(microtime(true) - $start, 2) . 's';
                } catch (\Throwable $e2) {
                    $log[] = "  ❌ {$label} BOTH mailers failed: " . $e2->getMessage();
                }
            }
        };

        $adminEmail = config('mail.from.address', 'order@shopwithzyra.in');
        $send($adminEmail, new \App\Mail\OrderConfirmationMail($order, isSellerNotification: true),  'Seller email');

        if (!empty($order->customer_email) && $order->customer_email !== $adminEmail) {
            $send($order->customer_email, new \App\Mail\OrderConfirmationMail($order, isSellerNotification: false), 'Buyer email');
        }

        $log[] = '';
    }

    return '<pre style="font-family:monospace;font-size:13px;padding:20px">'
         . implode("\n", $log)
         . '</pre>';
});