<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BulkProductActionRequest;
use App\Models\Product;
use App\Services\AuditLogger;
use App\Services\Catalogue\ProductService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Publishing, archiving, duplicating and bulk actions on products.
 */
class ProductActionController extends Controller
{
    public function __construct(private ProductService $products) {}

    public function status(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate(['status' => ['required', Rule::enum(ProductStatus::class)]]);
        $status = ProductStatus::from($validated['status']);

        Gate::authorize($status === ProductStatus::Active ? 'publish' : 'update', $product);

        $this->products->changeStatus($product, $status);

        $message = match ($status) {
            ProductStatus::Active => "{$product->name} is now published.",
            ProductStatus::Draft => "{$product->name} was moved to draft.",
            ProductStatus::Archived => "{$product->name} was archived.",
        };

        return back()->with('toast', $message);
    }

    public function duplicate(Request $request, Product $product): RedirectResponse
    {
        Gate::authorize('create', Product::class);

        $copy = $this->products->duplicate($product, $request->user());

        return redirect()->route('admin.products.edit', $copy)->with('toast', "Draft copy created. Review the SKU {$copy->sku} before publishing.");
    }

    public function bulk(BulkProductActionRequest $request, AuditLogger $audit): RedirectResponse
    {
        $action = $request->validated('action');
        $products = Product::query()->whereKey($request->validated('ids'))->get();

        $requiredAbility = match ($action) {
            'publish' => 'publish',
            'delete' => 'delete',
            default => 'update',
        };

        foreach ($products as $product) {
            Gate::authorize($requiredAbility, $product);
        }

        foreach ($products as $product) {
            match ($action) {
                'publish' => $product->update(['status' => ProductStatus::Active]),
                'unpublish', 'restore' => $product->update(['status' => ProductStatus::Draft]),
                'archive' => $product->update(['status' => ProductStatus::Archived]),
                'feature' => $product->update(['is_featured' => true]),
                'unfeature' => $product->update(['is_featured' => false]),
                'delete' => $this->products->delete($product),
            };
        }

        if ($action !== 'delete') {
            $audit->log("product.bulk.{$action}", null, BulkProductActionRequest::ACTIONS[$action].": {$products->count()} products.", ['ids' => $products->modelKeys()]);
        }

        return back()->with('toast', BulkProductActionRequest::ACTIONS[$action].' applied to '.$products->count().' '.str('product')->plural($products->count()).'.');
    }
}
