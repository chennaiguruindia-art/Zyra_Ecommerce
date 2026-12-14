<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Category;
use App\Models\InstagramItem;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class HomeController extends Controller
{
    /**
     * Home screen payload for mobile app: banners, categories, featured carousels.
     * Cached for 5 minutes (300 seconds) for ultra-fast response times.
     */
    public function index(): JsonResponse
    {
        $payload = Cache::remember('api_home_payload', 300, function () {
            $with = ['category', 'subcategory', 'sizes', 'colors', 'images'];

            $categories = Category::query()
                ->active()
                ->with('subcategories')
                ->withCount('products')
                ->get()
                ->map(fn (Category $category) => $category->toNavArray())
                ->values();

            $newArrivals = Product::query()->with($with)->latest()->take(8)->get()->map->toCatalogArray()->values();
            $bestSellers = Product::query()->with($with)->bestSeller()->take(8)->get()->map->toCatalogArray()->values();
            $trending = Product::query()->with($with)->trending()->take(8)->get()->map->toCatalogArray()->values();

            $heroBanner = Banner::query()->active()->where('position', 'hero')->first();
            $promoBanner = Banner::query()->active()->where('position', 'promo')->first();
            $allBanners = Banner::query()->active()->get();

            $liveHeroSlides = $this->liveHeroBanners();

            $instagramItems = InstagramItem::query()
                ->where('status', 1)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->map(fn (InstagramItem $item) => [
                    'id' => $item->id,
                    'url' => $item->url,
                    'image' => $item->image ? \App\Support\ProductImageStorage::url($item->image) : null,
                ])
                ->values();

            return [
                'success' => true,
                'hero_banner' => $liveHeroSlides[0] ?? ($heroBanner ? [
                    'id' => $heroBanner->id,
                    'title' => $heroBanner->title,
                    'subtitle' => $heroBanner->subtitle,
                    'image' => $heroBanner->image ? \App\Support\ProductImageStorage::url($heroBanner->image) : null,
                    'link' => $heroBanner->link,
                    'button_text' => $heroBanner->button_text,
                ] : null),
                'hero_banners' => $liveHeroSlides,
                'promo_banner' => $promoBanner ? [
                    'id' => $promoBanner->id,
                    'title' => $promoBanner->title,
                    'subtitle' => $promoBanner->subtitle,
                    'image' => $promoBanner->image ? \App\Support\ProductImageStorage::url($promoBanner->image) : null,
                    'link' => $promoBanner->link,
                    'button_text' => $promoBanner->button_text,
                ] : null,
                'banners' => !empty($liveHeroSlides) ? $liveHeroSlides : $allBanners->map(fn ($b) => [
                    'id' => $b->id,
                    'position' => $b->position,
                    'title' => $b->title,
                    'subtitle' => $b->subtitle,
                    'image' => $b->image ? \App\Support\ProductImageStorage::url($b->image) : null,
                    'link' => $b->link,
                    'button_text' => $b->button_text,
                ]),
                'offers' => [
                    'short_kurti_deal' => [
                        'active' => true,
                        'title' => 'Buy 2 or more items & get 1 Short Kurti @ ₹500',
                        'price' => 500,
                        'min_other_items' => 2,
                    ],
                    'coupons_at_checkout_only' => true,
                    'coupons' => [
                        ['code' => 'FIRSTORDER', 'description' => '₹100 OFF on your very first order'],
                        ['code' => 'ZYRA300', 'description' => '₹250 OFF on next order after a ₹3,000+ delivered purchase'],
                        ['code' => 'ZYRA500', 'description' => '₹500 OFF on next order after a ₹5,000+ delivered purchase'],
                    ],
                ],
                'categories' => $categories,
                'sections' => [
                    'new_arrivals' => $newArrivals,
                    'best_sellers' => $bestSellers,
                    'trending' => $trending,
                ],
                'instagram' => $instagramItems,
            ];
        });

        return response()->json($payload);
    }

    /**
     * Build the 5 live website hero banner slides with WebP & mobile variants.
     */
    protected function liveHeroBanners(): array
    {
        $defs = [
            [
                'id' => 1,
                'file' => 'Banner 1',
                'format' => 'jpg',
                'title' => 'Christmas Special Offer - Get ₹100 Off',
                'subtitle' => 'Shop now and enjoy a special Christmas offer',
                'link' => '/shop',
                'button_text' => 'Shop Now',
            ],
            [
                'id' => 2,
                'file' => 'Banner 2',
                'format' => 'jpg',
                'title' => 'Yellow Friday Sale - Six Weeks of Exciting Offers',
                'subtitle' => 'Extra 10% Off already live on our website (27 Nov 2026 - 01 Jan 2027)',
                'link' => '/shop',
                'button_text' => 'Shop Now',
            ],
            [
                'id' => 3,
                'file' => 'Banner 3',
                'format' => 'jpg',
                'title' => 'New Year Surprise Gifts With Every Purchase',
                'subtitle' => 'Celebrate the New Year with a surprise gift on every ZYRA order',
                'link' => '/shop',
                'button_text' => 'Shop Now',
            ],
            [
                'id' => 4,
                'file' => 'Banner 4',
                'title' => 'Yellow Friday Sale - Shop ₹3,000+ Get ₹300 Off & ₹5,000+ Get ₹500 Off',
                'subtitle' => 'Unlock ₹300 and ₹500 off coupons on your next purchase',
                'link' => '/shop',
                'button_text' => 'Shop Now',
            ],
            [
                'id' => 5,
                'file' => 'Banner 5',
                'format' => 'jpg',
                'title' => 'Happy New Year 2027 - First Website Order? Get ₹100 Off',
                'subtitle' => 'Special welcome offer on your first order with code FIRSTORDER',
                'link' => '/shop',
                'button_text' => 'Shop Now',
            ],
        ];

        $slides = [];
        foreach ($defs as $def) {
            $format = $def['format'] ?? 'webp';
            $deskImage = $def['file'] . '.' . $format;
            $mobImage = $def['file'] . '-mobile.' . $format;
            $png = $def['file'] . '.png';

            $deskPath = public_path('images/banners/' . $deskImage);
            $mobPath = public_path('images/banners/' . $mobImage);
            $pngPath = public_path('images/banners/' . $png);

            if (!file_exists($deskPath) && !file_exists($pngPath)) {
                continue;
            }

            $ver = @filemtime(file_exists($deskPath) ? $deskPath : $pngPath) ?: 1;
            $mobVer = @filemtime(file_exists($mobPath) ? $mobPath : $pngPath) ?: $ver;

            $slides[] = [
                'id' => $def['id'],
                'position' => 'hero',
                'title' => $def['title'],
                'subtitle' => $def['subtitle'],
                'image' => asset('images/banners/' . rawurlencode(file_exists($deskPath) ? $deskImage : $png)) . '?v=' . $ver,
                'mobile_image' => asset('images/banners/' . rawurlencode(file_exists($mobPath) ? $mobImage : $png)) . '?v=' . $mobVer,
                'fallback_image' => asset('images/banners/' . rawurlencode($png)) . '?v=' . (@filemtime($pngPath) ?: $ver),
                'link' => $def['link'],
                'button_text' => $def['button_text'],
            ];
        }

        return $slides;
    }
}
