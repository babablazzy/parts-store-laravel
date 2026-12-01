<?php

namespace App\Services\Import;

use App\Enums\InventoryMovementType;
use App\Enums\ProductStatus;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductType;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Inventory\InventoryService;
use App\Support\SlugGenerator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use SplFileObject;

/**
 * Two-step CSV import: preview() validates every row without writing anything,
 * import() applies only the rows the preview marked valid.
 *
 * Modes:
 *  - create_only: rows whose SKU already exists are reported as errors.
 *  - update_existing: rows whose SKU exists update that product (explicitly chosen).
 */
class ProductCsvImporter
{
    public const string MODE_CREATE_ONLY = 'create_only';

    public const string MODE_UPDATE_EXISTING = 'update_existing';

    public const int MAX_ROWS = 2000;

    public function __construct(private InventoryService $inventory, private AuditLogger $audit) {}

    /**
     * @return array{header_errors: array<int, string>, rows: array<int, array{line: int, data: array<string, ?string>, action: string, errors: array<int, string>}>}
     */
    public function preview(string $path, string $mode): array
    {
        $file = new SplFileObject($path);
        $file->setFlags(SplFileObject::READ_CSV | SplFileObject::SKIP_EMPTY | SplFileObject::READ_AHEAD | SplFileObject::DROP_NEW_LINE);

        $header = null;
        $rows = [];
        $lookups = $this->lookups();
        $seenSkus = [];

        foreach ($file as $index => $values) {
            if ($values === [null] || $values === false) {
                continue;
            }

            if ($header === null) {
                $header = array_map(fn ($column): string => Str::of((string) $column)->replace("\u{FEFF}", '')->trim()->lower()->snake()->toString(), $values);
                $missing = array_diff(ProductCsvColumns::REQUIRED, $header);

                if ($missing !== []) {
                    return ['header_errors' => ['Missing required columns: '.implode(', ', $missing).'. Download the template for the expected layout.'], 'rows' => []];
                }

                continue;
            }

            if (count($rows) >= self::MAX_ROWS) {
                return ['header_errors' => ['The file has more than '.self::MAX_ROWS.' rows. Split it into smaller files.'], 'rows' => []];
            }

            $data = $this->rowData($header, $values);
            $rows[] = $this->validateRow($index + 1, $data, $mode, $lookups, $seenSkus);
        }

        if ($header === null) {
            return ['header_errors' => ['The file is empty.'], 'rows' => []];
        }

        if ($rows === []) {
            return ['header_errors' => ['The file has a header row but no products.'], 'rows' => []];
        }

        return ['header_errors' => [], 'rows' => $rows];
    }

    /**
     * Import the valid rows from a preview.
     *
     * @param  array<int, array{line: int, data: array<string, ?string>, action: string, errors: array<int, string>}>  $rows
     * @return array{created: int, updated: int, skipped: int}
     */
    public function import(array $rows, ?User $user): array
    {
        $lookups = $this->lookups();
        $summary = ['created' => 0, 'updated' => 0, 'skipped' => 0];

        DB::transaction(function () use ($rows, $lookups, $user, &$summary): void {
            foreach ($rows as $row) {
                if ($row['errors'] !== []) {
                    $summary['skipped']++;

                    continue;
                }

                $row['action'] === 'update'
                    ? $this->updateProduct($row['data'], $lookups, $user)
                    : $this->createProduct($row['data'], $lookups, $user);

                $summary[$row['action'] === 'update' ? 'updated' : 'created']++;
            }
        });

        $this->audit->log('product.imported', null, "Imported products from CSV: {$summary['created']} created, {$summary['updated']} updated, {$summary['skipped']} skipped.", $summary);

        return $summary;
    }

    /**
     * @param  array<int, string>  $header
     * @param  array<int, ?string>  $values
     * @return array<string, ?string>
     */
    private function rowData(array $header, array $values): array
    {
        $data = [];

        foreach (ProductCsvColumns::IMPORT as $column) {
            $position = array_search($column, $header, true);
            $value = $position === false ? null : trim((string) ($values[$position] ?? ''));
            $data[$column] = $value === '' ? null : $value;
        }

        $data['status'] = $data['status'] !== null ? Str::lower($data['status']) : null;

        return $data;
    }

    /**
     * @param  array<string, ?string>  $data
     * @param  array{brands: Collection<string, int>, categories: Collection<string, int>, types: Collection<string, int>, skus: Collection<string, int>}  $lookups
     * @param  array<string, int>  $seenSkus
     * @return array{line: int, data: array<string, ?string>, action: string, errors: array<int, string>}
     */
    private function validateRow(int $line, array $data, string $mode, array $lookups, array &$seenSkus): array
    {
        $validator = Validator::make($data, [
            'sku' => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9._\-\/]+$/'],
            'name' => ['required', 'string', 'max:255'],
            'mpn' => ['nullable', 'string', 'max:100'],
            'brand' => ['nullable', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:255'],
            'product_type' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'cost_price' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'stock_quantity' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'description' => ['nullable', 'string', 'max:20000'],
            'status' => ['nullable', Rule::enum(ProductStatus::class)],
        ], ['sku.regex' => 'The SKU may only contain letters, numbers, dots, dashes, slashes and underscores.']);

        $errors = $validator->errors()->all();
        $skuKey = Str::lower((string) $data['sku']);

        foreach (['brand' => 'brands', 'category' => 'categories', 'product_type' => 'types'] as $column => $lookup) {
            if ($data[$column] !== null && ! $lookups[$lookup]->has(Str::lower($data[$column]))) {
                $errors[] = 'Unknown '.str_replace('_', ' ', $column)." \"{$data[$column]}\".";
            }
        }

        if ($data['sku'] !== null && isset($seenSkus[$skuKey])) {
            $errors[] = "Duplicate SKU {$data['sku']} (also on line {$seenSkus[$skuKey]}).";
        }

        $seenSkus[$skuKey] ??= $line;
        $exists = $data['sku'] !== null && $lookups['skus']->has($skuKey);

        if ($exists && $mode === self::MODE_CREATE_ONLY) {
            $errors[] = "SKU {$data['sku']} already exists. Choose \"Update existing products\" to update it.";
        }

        return ['line' => $line, 'data' => $data, 'action' => $exists ? 'update' : 'create', 'errors' => $errors];
    }

    /**
     * Case-insensitive name/slug lookups, loaded once per import.
     *
     * @return array{brands: Collection<string, int>, categories: Collection<string, int>, types: Collection<string, int>, skus: Collection<string, int>}
     */
    private function lookups(): array
    {
        $byNameAndSlug = fn (string $model): Collection => $model::query()->get(['id', 'name', 'slug'])
            ->flatMap(fn ($record): array => [Str::lower($record->name) => $record->id, Str::lower($record->slug) => $record->id]);

        return [
            'brands' => $byNameAndSlug(Brand::class),
            'categories' => $byNameAndSlug(Category::class),
            'types' => $byNameAndSlug(ProductType::class),
            'skus' => Product::query()->pluck('id', 'sku')->mapWithKeys(fn (int $id, string $sku): array => [Str::lower($sku) => $id]),
        ];
    }

    /**
     * @param  array<string, ?string>  $data
     * @param  array{brands: Collection<string, int>, categories: Collection<string, int>, types: Collection<string, int>, skus: Collection<string, int>}  $lookups
     * @return array<string, mixed>
     */
    private function attributes(array $data, array $lookups): array
    {
        return array_filter([
            'name' => $data['name'],
            'mpn' => $data['mpn'],
            'brand_id' => $data['brand'] !== null ? $lookups['brands'][Str::lower($data['brand'])] : null,
            'category_id' => $lookups['categories'][Str::lower($data['category'])],
            'product_type_id' => $lookups['types'][Str::lower($data['product_type'])],
            'price' => $data['price'],
            'cost_price' => $data['cost_price'],
            'description' => $data['description'],
            'status' => $data['status'],
        ], fn ($value): bool => $value !== null);
    }

    /**
     * @param  array<string, ?string>  $data
     * @param  array{brands: Collection<string, int>, categories: Collection<string, int>, types: Collection<string, int>, skus: Collection<string, int>}  $lookups
     */
    private function createProduct(array $data, array $lookups, ?User $user): void
    {
        $product = new Product([
            ...$this->attributes($data, $lookups),
            'sku' => $data['sku'],
            'currency' => config('store.currency'),
            'status' => $data['status'] ?? ProductStatus::Draft->value,
        ]);
        $product->slug = SlugGenerator::unique(Product::class, $data['name']);
        $product->save();

        $quantity = (int) ($data['stock_quantity'] ?? 0);

        if ($quantity > 0) {
            $this->inventory->adjust($product, InventoryMovementType::Import, $quantity, 'Opening stock from CSV import.', $user);
        }
    }

    /**
     * Updates only the columns present in the row. Stock changes go through the
     * inventory ledger as a recorded import correction.
     *
     * @param  array<string, ?string>  $data
     * @param  array{brands: Collection<string, int>, categories: Collection<string, int>, types: Collection<string, int>, skus: Collection<string, int>}  $lookups
     */
    private function updateProduct(array $data, array $lookups, ?User $user): void
    {
        $product = Product::query()->findOrFail($lookups['skus'][Str::lower($data['sku'])]);
        $product->update($this->attributes($data, $lookups));

        if ($data['stock_quantity'] !== null && (int) $data['stock_quantity'] !== $product->stock_quantity) {
            $this->inventory->adjust($product, InventoryMovementType::Import, (int) $data['stock_quantity'], 'Stock set by CSV import.', $user);
        }
    }
}
