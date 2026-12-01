<?php

namespace App\Support;

use App\Enums\ProductCondition;
use App\Models\Product;

/**
 * schema.org Product data built only from values the product actually has.
 */
class ProductStructuredData
{
    /**
     * @return array<string, mixed>
     */
    public static function for(Product $product): array
    {
        $images = $product->images->map(fn ($image) => $image->src())->values()->all();

        $offer = array_filter([
            '@type' => 'Offer',
            'url' => route('products.show', $product),
            'price' => number_format((float) $product->currentPrice(), 2, '.', ''),
            'priceCurrency' => $product->currency,
            'availability' => $product->stockStatus()->schemaAvailability(),
            'itemCondition' => match ($product->condition) {
                ProductCondition::New => 'https://schema.org/NewCondition',
                ProductCondition::Refurbished => 'https://schema.org/RefurbishedCondition',
                ProductCondition::Used => 'https://schema.org/UsedCondition',
            },
            'seller' => ['@type' => 'Organization', 'name' => config('store.name')],
        ], fn ($value) => $value !== null && $value !== '');

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->name,
            'description' => $product->seoDescription() ?: null,
            'sku' => $product->sku,
            'mpn' => $product->mpn,
            'brand' => $product->brand ? ['@type' => 'Brand', 'name' => $product->brand->name] : null,
            'category' => $product->category?->name,
            'image' => $images !== [] ? $images : null,
            'offers' => $offer,
        ], fn ($value) => $value !== null && $value !== '' && $value !== []);
    }
}
