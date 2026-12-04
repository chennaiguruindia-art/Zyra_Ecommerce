<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Support\MetaConversionsApi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MetaTrackingTest extends TestCase
{
    use RefreshDatabase;

    public function test_clean_custom_data_enforces_positive_value_and_iso_currency(): void
    {
        $valid = MetaConversionsApi::cleanCustomData([
            'value' => '1499.505',
            'currency' => '₹inr ',
            'content_type' => 'product',
            'content_ids' => ['12'],
        ]);

        $this->assertSame(1499.51, $valid['value']);
        $this->assertSame('INR', $valid['currency']);
        $this->assertSame(['12'], $valid['content_ids']);

        $zeroValue = MetaConversionsApi::cleanCustomData([
            'value' => 0,
            'currency' => 'INR',
            'content_type' => 'product',
        ]);

        $this->assertArrayNotHasKey('value', $zeroValue);
        $this->assertArrayNotHasKey('currency', $zeroValue);

        $currencyWithoutValue = MetaConversionsApi::cleanCustomData([
            'currency' => 'INR',
            'content_type' => 'product',
        ]);

        $this->assertArrayNotHasKey('currency', $currencyWithoutValue);
    }

    public function test_product_page_renders_hardened_meta_pixel_and_view_content(): void
    {
        $cat = Category::create([
            'name' => 'Kurtis',
            'slug' => 'kurtis',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $product = Product::create([
            'category_id' => $cat->id,
            'name' => 'ZYRA Meta Ready Kurti',
            'slug' => 'zyra-meta-ready-kurti',
            'price' => 1299.00,
            'stock_units' => 5,
            'in_stock' => true,
            'is_visible' => true,
        ]);

        $response = $this->get('/product/' . $product->id);

        $response->assertStatus(200);
        $response->assertSee("fbq('init'", false);
        $response->assertSee('window.zyraMeta', false);
        $response->assertSee('sanitize(data)', false);
        $response->assertSee("window.zyraMeta.track('ViewContent', payload)", false);
        $response->assertSee('payload.value = productPrice', false);
        $response->assertSee("payload.currency = 'INR'", false);
    }
}
