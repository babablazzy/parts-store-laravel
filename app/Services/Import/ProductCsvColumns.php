<?php

namespace App\Services\Import;

/**
 * Column layout shared by the CSV template, export and import.
 */
class ProductCsvColumns
{
    /**
     * @var array<int, string>
     */
    public const array IMPORT = [
        'sku', 'name', 'mpn', 'brand', 'category', 'product_type',
        'price', 'cost_price', 'stock_quantity', 'description', 'status',
    ];

    /**
     * @var array<int, string>
     */
    public const array REQUIRED = ['sku', 'name', 'category', 'product_type', 'price'];

    /**
     * Extra read-only columns included in exports; ignored on import.
     *
     * @var array<int, string>
     */
    public const array EXPORT_EXTRAS = ['sale_price', 'slug', 'updated_at'];
}
