<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Color;
use App\Models\Product;
use App\Models\Size;
use App\Models\Subcategory;
use App\Services\MetaCatalogFeedService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogCsvExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_csv_streams_valid_70_column_meta_feed(): void
    {
        $kurtis = Category::create([
            'name' => 'Kurtis',
            'slug' => 'kurtis',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $twoPcs = Subcategory::create([
            'category_id' => $kurtis->id,
            'name' => '2 Pcs Set',
            'slug' => '2-pcs-set',
            'sort_order' => 1,
        ]);

        $visible = Product::create([
            'category_id' => $kurtis->id,
            'subcategory_id' => $twoPcs->id,
            'name' => 'ZYRA Celeste Pink Pearl',
            'slug' => 'zyra-celeste-pink-pearl',
            'sku' => 'ZYR-KUR-001',
            'price' => 1799.00,
            'old_price' => 1999.00,
            'discount' => 10,
            'stock_units' => 9,
            'in_stock' => true,
            'is_visible' => true,
            'image' => 'https://zyralifestyle.in/media/products/celeste.jpg',
            'material' => 'Slub Silk',
            'care' => 'Dry Clean Only',
            'description' => 'Handcrafted festive two-piece kurti set.',
            'weight' => 0.65,
        ]);

        $sizeS = Size::create(['name' => 'S']);
        $sizeM = Size::create(['name' => 'M']);
        $colorPink = Color::create(['name' => 'Pink', 'hex_code' => '#ffc0cb']);
        $visible->sizes()->attach([$sizeS->id => ['stock' => 4], $sizeM->id => ['stock' => 5]]);
        $visible->colors()->attach([$colorPink->id]);

        Product::create([
            'category_id' => $kurtis->id,
            'name' => 'Hidden Draft Product',
            'slug' => 'hidden-draft-product',
            'sku' => 'ZYR-HID-002',
            'price' => 999.00,
            'stock_units' => 5,
            'in_stock' => true,
            'is_visible' => false,
        ]);

        $response = $this->get('/catalog.csv');

        $response->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));

        $content = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $csvBody = substr($content, 3);

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $csvBody);
        rewind($stream);

        $rows = [];
        while (($row = fgetcsv($stream)) !== false) {
            $rows[] = $row;
        }
        fclose($stream);

        // Row 0: template descriptions, Row 1: Meta headers, Row 2: visible product only
        $this->assertCount(3, $rows);
        $this->assertCount(70, $rows[0]);
        $this->assertSame(MetaCatalogFeedService::HEADERS, $rows[1]);
        $this->assertCount(70, $rows[2]);

        $record = array_combine($rows[1], $rows[2]);
        $this->assertSame((string) $visible->id, $record['id']);
        $this->assertSame('ZYRA Celeste Pink Pearl', $record['title']);
        $this->assertSame('in stock', $record['availability']);
        $this->assertSame('new', $record['condition']);
        $this->assertStringEndsWith('/product/' . $visible->id, $record['link']);
        $this->assertSame('https://zyralifestyle.in/media/products/celeste.jpg', $record['image_link']);
        $this->assertSame('ZYRA', $record['brand']);
        $this->assertSame('1999.00 INR', $record['price']);
        $this->assertSame('1799.00 INR', $record['sale_price']);
        $this->assertSame('9', $record['quantity_to_sell_on_facebook']);
        $this->assertSame('female', $record['gender']);
        $this->assertSame('Pink', $record['color']);
        $this->assertSame('S, M', $record['size']);
        $this->assertSame('adult', $record['age_group']);
        $this->assertSame('Slub Silk', $record['material']);
        $this->assertSame('0.65 kg', $record['shipping_weight']);
        $this->assertSame('Yes', $record['is_outfit_set']);
        $this->assertSame('Dry Clean Only', $record['fabric_care_instructions[0]']);
        $this->assertSame('IN', $record['size_system']);
    }

    public function test_catalog_csv_can_omit_description_header_row(): void
    {
        $cat = Category::create([
            'name' => 'Tops',
            'slug' => 'tops',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        Product::create([
            'category_id' => $cat->id,
            'name' => 'NO SALE TOP',
            'slug' => 'no-sale-top',
            'price' => 899.00,
            'old_price' => null,
            'stock_units' => 0,
            'in_stock' => false,
            'is_visible' => true,
            'description' => 'ALL CAPS DESCRIPTION TEXT',
        ]);

        $response = $this->get('/catalog.csv?descriptions=0');
        $response->assertStatus(200);

        $csvBody = substr($response->streamedContent(), 3);
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $csvBody);
        rewind($stream);

        $rows = [];
        while (($row = fgetcsv($stream)) !== false) {
            $rows[] = $row;
        }
        fclose($stream);

        $this->assertCount(2, $rows);
        $this->assertSame(MetaCatalogFeedService::HEADERS, $rows[0]);

        $record = array_combine($rows[0], $rows[1]);
        $this->assertSame('out of stock', $record['availability']);
        $this->assertSame('899.00 INR', $record['price']);
        $this->assertSame('', $record['sale_price']);
        $this->assertSame('', $record['quantity_to_sell_on_facebook']);
        $this->assertSame('All Caps Description Text', $record['description']);
    }
}
