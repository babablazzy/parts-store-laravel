<?php

namespace App\Services\Import;

use App\Models\Product;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Streams the catalogue as CSV in chunks, so large catalogues never load into memory at once.
 */
class ProductCsvExporter
{
    public function download(string $filename): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $output = fopen('php://output', 'w');
            fwrite($output, "\u{FEFF}");
            fputcsv($output, [...ProductCsvColumns::IMPORT, ...ProductCsvColumns::EXPORT_EXTRAS]);

            Product::query()
                ->with(['brand:id,name', 'category:id,name', 'productType:id,name'])
                ->orderBy('id')
                ->chunkById(500, function ($products) use ($output): void {
                    foreach ($products as $product) {
                        fputcsv($output, array_map($this->escape(...), [
                            $product->sku,
                            $product->name,
                            $product->mpn,
                            $product->brand?->name,
                            $product->category?->name,
                            $product->productType?->name,
                            $product->price,
                            $product->cost_price,
                            $product->stock_quantity,
                            $product->description,
                            $product->status->value,
                            $product->sale_price,
                            $product->slug,
                            $product->updated_at?->toDateTimeString(),
                        ]));
                    }
                });

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function template(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $output = fopen('php://output', 'w');
            fputcsv($output, ProductCsvColumns::IMPORT);
            fputcsv($output, ['EXAMPLE-SKU-001', 'Example 32in LED TV Power Board', 'BN44-00000A', 'Samsung', 'Power Boards', 'TV Power Board', '25000', '18000', '10', 'Replacement power board.', 'draft']);
            fclose($output);
        }, 'product-import-template.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Prevent spreadsheet formula injection for text that starts with a formula character.
     */
    private function escape(mixed $value): mixed
    {
        if (is_string($value) && $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
