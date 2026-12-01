<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RecordStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BrandRequest;
use App\Models\Brand;
use App\Services\Catalogue\BrandService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BrandController extends Controller
{
    public function __construct(private BrandService $brands) {}

    public function index(Request $request): View
    {
        $showArchived = $request->boolean('archived');
        $search = $request->string('q')->trim()->limit(100, '')->toString();

        return view('admin.brands.index', [
            'brands' => Brand::query()
                ->withCount('products')
                ->when($showArchived, fn ($query) => $query->where('status', RecordStatus::Archived), fn ($query) => $query->where('status', '!=', RecordStatus::Archived))
                ->when($search !== '', fn ($query) => $query->where('name', 'like', '%'.addcslashes($search, '%_\\').'%'))
                ->orderBy('name')
                ->paginate(25)
                ->withQueryString(),
            'showArchived' => $showArchived,
            'search' => $search,
            'archivedCount' => Brand::query()->where('status', RecordStatus::Archived)->count(),
        ]);
    }

    public function create(): View
    {
        return view('admin.brands.form', ['brand' => new Brand(['status' => RecordStatus::Active])]);
    }

    public function store(BrandRequest $request): RedirectResponse
    {
        $brand = $this->brands->save(new Brand, $request->validated(), $request->file('logo'));

        return redirect()->route('admin.brands.index')->with('toast', "Brand {$brand->name} was created.");
    }

    public function edit(Brand $brand): View
    {
        return view('admin.brands.form', [
            'brand' => $brand->loadCount('products'),
            'reassignOptions' => Brand::query()->whereKeyNot($brand->id)->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function update(BrandRequest $request, Brand $brand): RedirectResponse
    {
        $this->brands->save($brand, $request->validated(), $request->file('logo'));

        return redirect()->route('admin.brands.index')->with('toast', "Brand {$brand->name} was saved.");
    }

    public function archive(Brand $brand): RedirectResponse
    {
        $this->brands->changeStatus($brand, RecordStatus::Archived);

        return back()->with('toast', "{$brand->name} was archived and hidden from the store.");
    }

    public function restore(Brand $brand): RedirectResponse
    {
        $this->brands->changeStatus($brand, RecordStatus::Active);

        return back()->with('toast', "{$brand->name} was restored.");
    }

    public function destroy(Request $request, Brand $brand): RedirectResponse
    {
        $validated = $request->validate([
            'reassign_to' => ['nullable', 'string', Rule::in([BrandService::REMOVE_BRAND, ...Brand::query()->whereKeyNot($brand->id)->pluck('id')->map(fn ($id) => (string) $id)->all()])],
        ]);

        $target = match ($validated['reassign_to'] ?? null) {
            null => null,
            BrandService::REMOVE_BRAND => BrandService::REMOVE_BRAND,
            default => Brand::find($validated['reassign_to']),
        };

        $this->brands->delete($brand, $target);

        return redirect()->route('admin.brands.index')->with('toast', "{$brand->name} was deleted.");
    }
}
