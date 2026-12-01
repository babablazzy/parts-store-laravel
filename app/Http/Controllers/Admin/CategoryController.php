<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RecordStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use App\Services\Catalogue\CategoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function __construct(private CategoryService $categories) {}

    public function index(Request $request): View
    {
        $showArchived = $request->boolean('archived');

        $all = Category::query()
            ->withCount(['products', 'children'])
            ->when(! $showArchived, fn ($query) => $query->where('status', '!=', RecordStatus::Archived))
            ->when($showArchived, fn ($query) => $query->where('status', RecordStatus::Archived))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('admin.categories.index', [
            'rows' => $showArchived ? $all->map(fn (Category $category) => ['category' => $category, 'depth' => 0]) : $this->tree($all),
            'showArchived' => $showArchived,
            'archivedCount' => Category::query()->where('status', RecordStatus::Archived)->count(),
        ]);
    }

    public function create(): View
    {
        return view('admin.categories.form', ['category' => new Category(['status' => RecordStatus::Active]), 'parentOptions' => $this->parentOptions(null)]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $category = $this->categories->save(new Category, $request->validated(), $request->file('image'));

        return redirect()->route('admin.categories.index')->with('toast', "Category {$category->name} was created.");
    }

    public function edit(Category $category): View
    {
        return view('admin.categories.form', [
            'category' => $category->loadCount('products'),
            'parentOptions' => $this->parentOptions($category),
            'reassignOptions' => Category::query()->whereKeyNot([$category->id, ...$category->descendantIds()])->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $this->categories->save($category, $request->validated(), $request->file('image'));

        return redirect()->route('admin.categories.index')->with('toast', "Category {$category->name} was saved.");
    }

    public function archive(Category $category): RedirectResponse
    {
        $this->categories->changeStatus($category, RecordStatus::Archived);

        return back()->with('toast', "{$category->name} was archived and hidden from the store.");
    }

    public function restore(Category $category): RedirectResponse
    {
        $this->categories->changeStatus($category, RecordStatus::Active);

        return back()->with('toast', "{$category->name} was restored.");
    }

    public function destroy(Request $request, Category $category): RedirectResponse
    {
        $validated = $request->validate(['reassign_to' => ['nullable', 'integer', Rule::exists('categories', 'id')]]);

        $this->categories->delete($category, isset($validated['reassign_to']) ? Category::find($validated['reassign_to']) : null);

        return redirect()->route('admin.categories.index')->with('toast', "{$category->name} was deleted.");
    }

    /**
     * Flatten categories into display order with their depth.
     *
     * @param  Collection<int, Category>  $categories
     * @return Collection<int, array{category: Category, depth: int}>
     */
    private function tree(Collection $categories, ?int $parentId = null, int $depth = 0): Collection
    {
        $ids = $categories->pluck('id')->all();

        return $categories
            ->filter(fn (Category $category): bool => $parentId === null
                ? ($category->parent_id === null || ! in_array($category->parent_id, $ids, true))
                : $category->parent_id === $parentId)
            ->flatMap(fn (Category $category): array => [
                ['category' => $category, 'depth' => $depth],
                ...$this->tree($categories, $category->id, $depth + 1)->all(),
            ])
            ->values();
    }

    /**
     * Valid parents: anything except the category itself and its descendants.
     *
     * @return Collection<int, string>
     */
    private function parentOptions(?Category $category): Collection
    {
        $excluded = $category ? [$category->id, ...$category->descendantIds()] : [];

        return Category::query()->whereKeyNot($excluded)->where('status', '!=', RecordStatus::Archived)->orderBy('name')->pluck('name', 'id');
    }
}
