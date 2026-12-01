<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CouponScope;
use App\Enums\CouponType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CouponRequest;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Product;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CouponController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function index(): View
    {
        return view('admin.coupons.index', [
            'coupons' => Coupon::query()->withCount('redemptions')->latest('id')->paginate(25),
        ]);
    }

    public function create(): View
    {
        return view('admin.coupons.form', $this->formData(new Coupon(['type' => CouponType::Percentage, 'applies_to' => CouponScope::All, 'is_active' => true])));
    }

    public function store(CouponRequest $request): RedirectResponse
    {
        $coupon = $this->save(new Coupon, $request);

        return redirect()->route('admin.coupons.index')->with('toast', "Coupon {$coupon->code} was created.");
    }

    public function edit(Coupon $coupon): View
    {
        return view('admin.coupons.form', $this->formData($coupon->load(['products:id', 'categories:id'])->loadCount('redemptions')));
    }

    public function update(CouponRequest $request, Coupon $coupon): RedirectResponse
    {
        $this->save($coupon, $request);

        return redirect()->route('admin.coupons.index')->with('toast', "Coupon {$coupon->code} was saved.");
    }

    /**
     * Used coupons are kept for order history and switched off instead of deleted.
     */
    public function destroy(Coupon $coupon): RedirectResponse
    {
        if ($coupon->redemptions()->exists()) {
            $coupon->update(['is_active' => false]);
            $this->audit->log('coupon.deactivated', $coupon, "Deactivated used coupon {$coupon->code}.");

            return redirect()->route('admin.coupons.index')->with('toast', "{$coupon->code} has been used, so it was switched off instead of deleted.");
        }

        $coupon->delete();
        $this->audit->log('coupon.deleted', null, "Deleted coupon {$coupon->code}.");

        return redirect()->route('admin.coupons.index')->with('toast', "Coupon {$coupon->code} was deleted.");
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Coupon $coupon): array
    {
        return [
            'coupon' => $coupon,
            'categories' => Category::query()->orderBy('name')->pluck('name', 'id'),
            'products' => Product::query()->orderBy('name')->limit(500)->get(['id', 'name', 'sku'])->mapWithKeys(fn (Product $product): array => [$product->id => "{$product->name} ({$product->sku})"]),
        ];
    }

    private function save(Coupon $coupon, CouponRequest $request): Coupon
    {
        DB::transaction(function () use ($coupon, $request): void {
            $coupon->fill($request->couponData())->save();
            $coupon->products()->sync($request->validated('applies_to') === CouponScope::Products->value ? $request->validated('product_ids', []) : []);
            $coupon->categories()->sync($request->validated('applies_to') === CouponScope::Categories->value ? $request->validated('category_ids', []) : []);
        });

        $this->audit->log('coupon.saved', $coupon, "Saved coupon {$coupon->code}.");

        return $coupon;
    }
}
