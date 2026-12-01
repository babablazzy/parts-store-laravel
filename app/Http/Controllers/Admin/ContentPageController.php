<?php

namespace App\Http\Controllers\Admin;

use App\Contracts\MediaStorage;
use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Services\AuditLogger;
use App\Support\SafeMarkdown;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin → Pages: built-in information pages and custom pages.
 */
class ContentPageController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function index(): View
    {
        $pages = Page::query()->orderBy('title')->get()->keyBy('slug');

        return view('admin.content.pages.index', [
            'builtIn' => collect(Page::BUILT_IN)->map(fn (array $definition, string $slug): array => [
                'slug' => $slug,
                'title' => $pages[$slug]->title ?? $definition[1],
                'page' => $pages[$slug] ?? null,
                'url' => route($definition[0]),
            ]),
            'custom' => $pages->reject(fn (Page $page): bool => $page->isBuiltIn())->values(),
        ]);
    }

    public function create(Request $request): View
    {
        $slug = (string) $request->query('slug', '');
        $builtIn = Page::BUILT_IN[$slug] ?? null;

        return view('admin.content.pages.form', [
            'page' => new Page(['slug' => $builtIn ? $slug : '', 'title' => $builtIn[1] ?? '', 'status' => ContentStatus::Draft]),
        ]);
    }

    public function store(Request $request, MediaStorage $media): RedirectResponse
    {
        $page = $this->save(new Page, $request, $media);

        return redirect()->route('admin.content.pages.edit', $page)->with('toast', "Page “{$page->title}” saved.");
    }

    public function edit(Page $page): View
    {
        return view('admin.content.pages.form', ['page' => $page]);
    }

    public function update(Request $request, Page $page, MediaStorage $media): RedirectResponse
    {
        $this->save($page, $request, $media);

        return back()->with('toast', "Page “{$page->title}” saved.");
    }

    public function destroy(Page $page): RedirectResponse
    {
        $page->delete();
        $this->audit->log('content.page_deleted', null, "Deleted page {$page->slug}.");

        return redirect()->route('admin.content.pages.index')->with('toast', $page->isBuiltIn() ? 'Custom text removed; the built-in page is shown again.' : 'Page deleted.');
    }

    /**
     * Live preview for the Markdown editor (rendered exactly as the public page will be).
     */
    public function preview(Request $request): JsonResponse
    {
        $validated = $request->validate(['body' => ['nullable', 'string', 'max:200000']]);

        return response()->json(['html' => SafeMarkdown::render($validated['body'] ?? '')]);
    }

    private function save(Page $page, Request $request, MediaStorage $media): Page
    {
        $request->merge(['slug' => Str::slug((string) ($request->input('slug') ?: $request->input('title')))]);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('pages', 'slug')->ignore($page->id)],
            'excerpt' => ['nullable', 'string', 'max:300'],
            'body' => ['nullable', 'string', 'max:200000'],
            'featured_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_featured_image' => ['boolean'],
            'featured_image_alt' => ['nullable', 'string', 'max:200'],
            'seo_title' => ['nullable', 'string', 'max:70'],
            'meta_description' => ['nullable', 'string', 'max:160'],
            'status' => ['required', Rule::enum(ContentStatus::class)],
            'published_at' => ['nullable', 'date'],
        ]);

        // A built-in page keeps its address.
        if ($page->exists && $page->isBuiltIn()) {
            $validated['slug'] = $page->slug;
        }

        $page->fill(collect($validated)->except(['featured_image', 'remove_featured_image'])->all());
        $page->updated_by = $request->user()->id;

        if ($request->boolean('remove_featured_image')) {
            $page->featured_image_url = null;
        }

        if ($request->hasFile('featured_image')) {
            $stored = $media->store($request->file('featured_image'), 'pages');
            $page->featured_image_url = str_starts_with($stored->url, 'http') ? $stored->url : asset($stored->url);
        }

        if ($page->status === ContentStatus::Published && $page->published_at === null) {
            $page->published_at = now();
        }

        $page->save();
        $this->audit->log('content.page_saved', $page, "Saved page {$page->slug} ({$page->status->label()}).");

        return $page;
    }
}
