<?php

namespace App\Services;

use App\Models\Product;

/**
 * Builds and streams Meta (Facebook / Instagram) Product Catalog CSV feeds
 * matching the 70-column Commerce Manager template.
 */
class MetaCatalogFeedService
{
    public const BRAND = 'ZYRA';
    public const DEFAULT_BASE_URL = 'https://zyralifestyle.in';

    /**
     * Optional Meta template Row 1 (#-prefixed field descriptions).
     *
     * @var array<int, string>
     */
    public const TEMPLATE_DESCRIPTIONS = [
        "# Required | A unique content ID for the item. Use the item's SKU if you can. Each content ID must appear only once in your catalog. To run dynamic ads this ID must exactly match the content ID for the same item in your Meta Pixel code. Character limit: 100",
        "# Required | A specific and relevant title for the item. See title specifications: https://www.facebook.com/business/help/2104231189874655 Character limit: 200",
        "# Required | A short and relevant description of the item. Include specific or unique product features like material or color. Use plain text and don't enter text in all capital letters. See description specifications: https://www.facebook.com/business/help/2302017289821154 Character limit: 9999",
        "# Required | The current availability of the item. | Supported values: in stock; out of stock",
        "# Required | The current condition of the item. | Supported values: new; used",
        "# Required | The URL of the specific product page where people can buy the item.",
        "# Required | The URL for the main image of your item. Images must be in a supported format (JPG/GIF/PNG) and at least 500 x 500 pixels.",
        "# Required | Let buyers know the brand of this item.",
        "# Optional | The price of the item. Format the price as a number followed by the 3-letter currency code (ISO 4217 standards). Use a period (.) as the decimal point; don't use a comma.",
        "# Optional | The Google product category for the item. Learn more about product categories: https://www.facebook.com/business/help/526764014610932.",
        "# Optional | The Facebook product category for the item. Learn more about product categories: https://www.facebook.com/business/help/526764014610932.",
        "# Optional | The quantity of this item you have to sell on Facebook and Instagram with checkout. Must be 1 or higher or the item won't be buyable",
        "# Optional | The discounted price of the item if it's on sale. Format the price as a number followed by the 3-letter currency code (ISO 4217 standards). Use a period (.) as the decimal point; don't use a comma. A sale price is required if you want to use an overlay for discounted prices.",
        "# Optional | The time range for your sale period. Includes the date and time/time zone when your sale starts and ends. If this field is blank any items with a sale_price remain on sale until you remove the sale price. Use this format: YYYY-MM-DDT23:59+00:00/YYYY-MM-DDT23:59+00:00. Enter the start date as YYYY-MM-DD. Enter a 'T'. Enter the start time in 24-hour format (00:00 to 23:59) followed by the UTC time zone (-12:00 to +14:00). Enter '/' and then repeat the same format for your end date and time. The example row below uses PST time zone (-08:00).",
        "# Optional | Use this field to create variants of the same item. Enter the same group ID for all variants within a group. Learn more about variants: https://www.facebook.com/business/help/2256580051262113 Character limit: 100.",
        "# Optional | The gender of a person that the item is targeted towards. | Supported values: female; male; unisex",
        "# Optional | Describe item color.",
        "# Optional | Size of the item as a word; abbreviation or number.",
        "# Optional | The age group that the item is targeted towards. | Supported values: adult; all ages; infant; kids; newborn; teen; toddler",
        "# Optional | Let buyers know what this item is made of.",
        "# Optional | Describe the pattern or graphic print on this item.",
        "# Optional | Shipping details for the item. Format as Country:Region:Service:Price. Include the 3-letter ISO 4217 currency code in the price. Enter the price as 0.0 to use the free shipping overlay in your ads. Use a semi-colon ';' or a comma \";\" to separate multiple shipping details for different regions or countries. Only people in the specified region or country will see shipping details for that region or country. You can leave out the region (keep the double '::') if your shipping details are the same for an entire country.",
        "# Optional | The shipping weight of the item. Include the unit of measurement (lb/oz/g/kg).",
        "# Optional | Legal disclaimer text for product offers. This text provides important legal or regulatory information that must be displayed with the product offer. For example: \"Valid while supplies last. Terms and conditions apply.\"",
        "# Optional | URL linking to the full disclaimer text. This provides a link to a page containing the complete disclaimer information for the product offer. For example: \"https://example.com/terms-and-conditions\"",
        "# Optional | The URL for a video of your product. Link should be a videos file on a file hosting website; not a video player. Videos must be in a supported format (.3g2; .3gp; .3gpp; .asf; .avi; .dat; .divx; .dv; .f4v; .flv; .gif; .m2ts; .m4v; .mkv; .mod; .mov; .mp4; .mpe; .mpeg; .mpeg4; .mpg; .mts; .nsv; .ogm; .ogv; .qt; .tod; .ts; .vob or .wmv).",
        "# Optional | The URL for a video of your product. Link should be a videos file on a file hosting website; not a video player. Videos must be in a supported format (.3g2; .3gp; .3gpp; .asf; .avi; .dat; .divx; .dv; .f4v; .flv; .gif; .m2ts; .m4v; .mkv; .mod; .mov; .mp4; .mpe; .mpeg; .mpeg4; .mpg; .mts; .nsv; .ogm; .ogv; .qt; .tod; .ts; .vob or .wmv).",
        "# Optional | The item’s Global Trade Item Number (GTIN). Recommended to help classify the item. May appear on the barcode; packaging or book cover. Only provide GTIN if you’re sure it’s correct. GTIN types include UPC (12 digits); EAN (13 digits); JAN (8 or 13 digits); ISBN (13 digits) or ITF-14 (14 digits)",
        "# Optional | Add labels to products to help filter them into product sets. Max characters: 110 per label; 5000 labels per product",
        "# Optional | Add labels to products to help filter them into product sets. Max characters: 110 per label; 5000 labels per product",
        "# Optional | Describe the fashion style of this item.",
        "# Optional | The general grouping of different sizes based on age & gender.",
        "# Optional | The numeric size of the inseam for items like pants; jeans and leggings. Does not include generic sizes like small.",
        "# Optional | The numeric size of the waist for lower body garments. Does not include generic sizes like Small.",
        "# Optional | The numeric size of the chest measurement for the item. Does not include generic sizes like Small.",
        "# Optional | The numeric length value of skirts from waist to bottom. Does not include style values like Maxi.",
        "# Optional | The numeric length value of shirt sleeves. Does not include styles of shirt sleeves like 3/4 Sleeve.",
        "# Optional | The band size of the bra.",
        "# Optional | The cup size of the bra.",
        "# Optional | The neckline or neck style of the item.",
        "# Optional | The height where the waistline of the item lies on the body.",
        "# Optional | The general fit style of pants. Also applies to jeans.",
        "# Optional | The length style of pants. Also applies to jeans & leggings.",
        "# Optional | The post-process wash treatment that may alter color or texture of denim products.",
        "# Optional | Features; embellishments & finishes that are specific to jeans.",
        "# Optional | Features; embellishments & finishes that are specific to jeans.",
        "# Optional | The style or cut of pant legs. Also applies to jeans.",
        "# Optional | The style of sleeve length. Does not include sleeve styles.",
        "# Optional | The style of sleeves. Does not include sleeve length styles.",
        "# Optional | The style of the waist on the item. Can apply to pants or dresses.",
        "# Optional | The height style of socks.",
        "# Optional | The amount of sheerness or opacity of a product. Usually used for hosiery products.",
        "# Optional | The strap style for items like tops; bras; and swimsuits.",
        "# Optional | The style of collar on your item.",
        "# Optional | Indicates if your product is sexually suggestive and intended only for adults.",
        "# Optional | Indicates if the product has 2 or more different items that come as part of a matching or outfit set; like matching shirt & pants or bra & underwear set",
        "# Optional | The type of fastener used to close your item.",
        "# Optional | The type of special occasion(s) for which your item is intended or specialized.",
        "# Optional | The specific care instructions for how the fabric of your item should be cleaned. This can be found on the label of the item.",
        "# Optional | The specific care instructions for how the fabric of your item should be cleaned. This can be found on the label of the item.",
        "# Optional | The size system used by your item; usually corresponds to Country.",
        "# Optional | Indicates if the item is intended to be worn as a costume.",
        "# Optional | Additional features related to your item that might be important for buyers.",
        "# Optional | Additional features related to your item that might be important for buyers.",
        "# Optional | Standard features related to your item that might be important for buyers.",
        "# Optional | The particular character; person or entity that your item represents or is associated with.",
        "# Optional | The particular subject; theme or idea that your item represents or is associated with.",
        "# Optional | The particular sport or activity for which your item is intended.",
        "# Optional | The particular sports team that your item represents or is associated with.",
        "# Optional | The particular sports league that your item represents or is associated with.",
    ];

    /**
     * Exact 70 column headers from the Meta Product Catalog template.
     *
     * @var array<int, string>
     */
    public const HEADERS = [
        'id',
        'title',
        'description',
        'availability',
        'condition',
        'link',
        'image_link',
        'brand',
        'price',
        'google_product_category',
        'fb_product_category',
        'quantity_to_sell_on_facebook',
        'sale_price',
        'sale_price_effective_date',
        'item_group_id',
        'gender',
        'color',
        'size',
        'age_group',
        'material',
        'pattern',
        'shipping',
        'shipping_weight',
        'offer_disclaimer',
        'offer_disclaimer_url',
        'video[0].url',
        'video[0].tag[0]',
        'gtin',
        'product_tags[0]',
        'product_tags[1]',
        'style[0]',
        'clothing_size_type',
        'inseam',
        'waist_size',
        'chest_size',
        'sleeve_length',
        'skirt_length',
        'bra_band_size',
        'bra_cup_size',
        'neckline',
        'waist_rise',
        'pant_fit',
        'pant_length_style',
        'jean_wash',
        'denim_features[0]',
        'denim_features[1]',
        'pant_leg_style',
        'sleeve_length_style',
        'sleeve_style',
        'waist_style',
        'sock_rise',
        'sheerness',
        'upper_body_strap_configuration',
        'collar_style',
        'is_adult_product',
        'is_outfit_set',
        'closure',
        'occasion[0]',
        'fabric_care_instructions[0]',
        'fabric_care_instructions[1]',
        'size_system',
        'is_costume',
        'additional_features[0]',
        'additional_features[1]',
        'standard_features[0]',
        'character',
        'theme',
        'sport[0]',
        'sports_team[0]',
        'sports_league[0]',
    ];

    /**
     * Category slug -> [google_product_category, fb_product_category].
     *
     * @var array<string, array{0: string, 1: string}>
     */
    private const CATEGORY_TAXONOMY = [
        'tops' => ['Apparel & Accessories > Clothing > Shirts & Tops', "Clothing & Accessories > Women's Clothing"],
        'kurtis' => ['Apparel & Accessories > Clothing > Shirts & Tops', "Clothing & Accessories > Women's Clothing"],
        'maxi' => ['Apparel & Accessories > Clothing > Dresses', "Clothing & Accessories > Women's Clothing > Dresses"],
        'leggings' => ['Apparel & Accessories > Clothing > Pants', "Clothing & Accessories > Women's Clothing"],
        'nightwear' => ['Apparel & Accessories > Clothing > Sleepwear & Loungewear', "Clothing & Accessories > Women's Clothing"],
        'co-ords' => ['Apparel & Accessories > Clothing > Outfit Sets', "Clothing & Accessories > Women's Clothing"],
    ];

    /**
     * Stream all visible products as Meta Catalog CSV to the given file handle.
     *
     * @param  resource  $stream
     * @param  iterable<int, Product|array<string, mixed>>  $items
     */
    public function writeCsvToStream($stream, iterable $items, string $baseUrl = self::DEFAULT_BASE_URL, bool $includeDescriptionRow = true): void
    {
        // UTF-8 BOM ensures Excel opens currency symbols and Unicode text cleanly.
        fwrite($stream, "\xEF\xBB\xBF");

        if ($includeDescriptionRow) {
            fputcsv($stream, self::TEMPLATE_DESCRIPTIONS);
        }

        fputcsv($stream, self::HEADERS);

        foreach ($items as $item) {
            $normalized = $item instanceof Product ? $this->productToArray($item) : $item;
            fputcsv($stream, $this->buildRow($normalized, $baseUrl));
        }
    }

    /**
     * Build a single 70-column CSV row matching HEADERS order.
     *
     * @param  array<string, mixed>  $item
     * @return array<int, string>
     */
    public function buildRow(array $item, string $baseUrl = self::DEFAULT_BASE_URL): array
    {
        $baseUrl = rtrim($baseUrl ?: self::DEFAULT_BASE_URL, '/');
        $id = (string) ($item['id'] ?? '');
        $title = $this->cleanText((string) ($item['name'] ?? ''), 200);
        $description = $this->buildDescription($item, $title);

        $inStock = (bool) ($item['stock'] ?? $item['in_stock'] ?? false);
        $stockUnits = isset($item['stock_units']) ? (int) $item['stock_units'] : null;
        $availability = ($inStock && ($stockUnits === null || $stockUnits > 0)) ? 'in stock' : 'out of stock';

        $price = isset($item['price']) ? (float) $item['price'] : 0.0;
        $oldPrice = isset($item['old_price']) && $item['old_price'] !== null ? (float) $item['old_price'] : null;
        $hasSale = $oldPrice !== null && $oldPrice > $price && $price > 0;

        $formattedPrice = $this->formatInr($hasSale ? $oldPrice : $price);
        $formattedSalePrice = $hasSale ? $this->formatInr($price) : '';

        $categorySlug = strtolower(trim((string) ($item['category_slug'] ?? '')));
        [$googleCat, $fbCat] = self::CATEGORY_TAXONOMY[$categorySlug]
            ?? ['Apparel & Accessories > Clothing', "Clothing & Accessories > Women's Clothing"];

        $colors = $this->normalizeList($item['colors'] ?? []);
        $sizes = $this->normalizeList($item['sizes'] ?? []);

        $categoryName = $this->cleanText((string) ($item['category'] ?? ''), 110);
        $subcategoryName = $this->cleanText((string) ($item['subcategory'] ?? ''), 110);

        $weightVal = isset($item['weight']) && (float) $item['weight'] > 0 ? (float) $item['weight'] : 0.5;
        $shippingWeight = rtrim(rtrim(number_format($weightVal, 2, '.', ''), '0'), '.') . ' kg';

        $isOutfitSet = $this->isOutfitSet($categorySlug, $subcategoryName) ? 'Yes' : '';

        $imageUrl = $this->toAbsoluteUrl((string) ($item['image'] ?? ''), $baseUrl);
        $productUrl = $id !== '' ? "{$baseUrl}/product/{$id}" : "{$baseUrl}/shop";

        $rowMap = [
            'id' => $id,
            'title' => $title,
            'description' => $description,
            'availability' => $availability,
            'condition' => 'new',
            'link' => $productUrl,
            'image_link' => $imageUrl,
            'brand' => self::BRAND,
            'price' => $formattedPrice,
            'google_product_category' => $googleCat,
            'fb_product_category' => $fbCat,
            'quantity_to_sell_on_facebook' => ($availability === 'in stock' && $stockUnits && $stockUnits > 0) ? (string) $stockUnits : '',
            'sale_price' => $formattedSalePrice,
            'gender' => 'female',
            'color' => $this->cleanText(implode('/', array_slice($colors, 0, 3)), 100),
            'size' => $this->cleanText(implode(', ', $sizes), 100),
            'age_group' => 'adult',
            'material' => $this->cleanText((string) ($item['material'] ?? ''), 200),
            'shipping_weight' => $shippingWeight,
            'product_tags[0]' => $categoryName,
            'product_tags[1]' => $subcategoryName,
            'is_outfit_set' => $isOutfitSet,
            'fabric_care_instructions[0]' => $this->cleanText((string) ($item['care'] ?? ''), 200),
            'size_system' => 'IN',
        ];

        $row = [];
        foreach (self::HEADERS as $header) {
            $row[] = $rowMap[$header] ?? '';
        }

        return $row;
    }

    /**
     * Convert a Product Eloquent model to the normalized array expected by buildRow().
     *
     * @return array<string, mixed>
     */
    private function productToArray(Product $product): array
    {
        $data = $product->toCatalogArray();
        $data['weight'] = $product->weight !== null ? (float) $product->weight : 0.5;

        return $data;
    }

    /**
     * Build a clean plain-text description with deterministic fallback if empty.
     *
     * @param  array<string, mixed>  $item
     */
    private function buildDescription(array $item, string $title): string
    {
        $raw = $this->cleanText((string) ($item['description'] ?? ''), 9999);
        if ($raw === '') {
            $parts = array_filter([
                $title,
                !empty($item['category']) ? 'Category: ' . $item['category'] : null,
                !empty($item['material']) ? 'Material: ' . $item['material'] : null,
                !empty($item['care']) ? 'Care: ' . $item['care'] : null,
            ]);
            $raw = $this->cleanText(implode('. ', $parts), 9999);
        }

        // Meta rejects descriptions written in all capital letters.
        if ($raw !== '' && $raw === mb_strtoupper($raw, 'UTF-8') && preg_match('/[A-Z]/', $raw)) {
            $raw = mb_convert_case(mb_strtolower($raw, 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
        }

        return $raw;
    }

    private function formatInr(float $amount): string
    {
        return number_format(max(0, $amount), 2, '.', '') . ' INR';
    }

    private function cleanText(string $value, int $maxLength): string
    {
        $plain = html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $normalized = trim((string) preg_replace('/\s+/', ' ', $plain));

        if ($maxLength > 0 && mb_strlen($normalized, 'UTF-8') > $maxLength) {
            return rtrim(mb_substr($normalized, 0, $maxLength, 'UTF-8'));
        }

        return $normalized;
    }

    /**
     * @param  mixed  $raw
     * @return array<int, string>
     */
    private function normalizeList(mixed $raw): array
    {
        if (!is_array($raw)) {
            return [];
        }

        return array_values(array_filter(array_map(
            static fn ($v) => trim((string) $v),
            $raw
        ), static fn ($v) => $v !== ''));
    }

    private function isOutfitSet(string $categorySlug, string $subcategoryName): bool
    {
        if ($categorySlug === 'co-ords') {
            return true;
        }

        return (bool) preg_match('/\b(2|3)\s*pcs\s*set\b|\bset\b|\bco-ord/i', $subcategoryName);
    }

    private function toAbsoluteUrl(string $url, string $baseUrl): string
    {
        $url = trim($url);
        if ($url === '') {
            return '';
        }

        if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://')) {
            return $url;
        }

        return $baseUrl . '/' . ltrim($url, '/');
    }
}
