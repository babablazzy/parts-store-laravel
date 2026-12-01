<?php

namespace App\Http\Controllers\Admin;

use App\Contracts\MediaStorage;
use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Models\BlogCategory;
use App\Models\BlogTag;
use App\Models\Post;
use App\Models\Product;
use App\Services\AuditLogger;
use App\Support\SlugGenerator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin → Blog: write, schedule and publish articles.
 */
class PostController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function index(Request $request): View
    {
        $status = $request->string('status')->toString();

        return view('admin.content.posts.index', [
            'posts' => Post::query()
                ->with('category:id,name')
                ->when($status === 'draft', fn (Builder $query) => $query->where('status', ContentStatus::Draft))
                ->when($status === 'scheduled', fn (Builder $query) => $query->where('status', ContentStatus::Published)->where('published_at', '>', now()))
                ->when($status === 'published', fn (Builder $query) => $query->live())
                ->latest('updated_at')
                ->paginate(25)
                ->withQueryString(),
            'status' => $status,
        ]);
    }

    public function create(): View
    {
        return view('admin.content.posts.form', $this->formData(new Post(['status' => ContentStatus::Draft])));
    }

    public function store(Request $request, MediaStorage $media): RedirectResponse
    {
        $post = $this->save(new Post, $request, $media);

        return redirect()->route('admin.content.posts.edit', $post)->with('toast', "Article “{$post->title}” saved.");
    }

    public function edit(Post $post): View
    {
        return view('admin.content.posts.form', $this->formData($post->load(['tags:id,name', 'products:id,name,sku'])));
    }

    public function update(Request $request, Post $post, MediaStorage $media): RedirectResponse
    {
        $this->save($post, $request, $media);

        return back()->with('toast', "Article “{$post->title}” saved.");
    }

    public function destroy(Post $post): RedirectResponse
    {
        $post->delete();
        $this->audit->log('content.post_deleted', null, "Deleted article {$post->slug}.");

        return redirect()->route('admin.content.posts.index')->with('toast', 'Article deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Post $post): array
    {
        return [
            'post' => $post,
            'categories' => BlogCategory::query()->orderBy('name')->pluck('name', 'id'),
            'products' => Product::query()->published()->orderBy('name')->limit(1000)->get(['id', 'name', 'sku'])
                ->mapWithKeys(fn (Product $product): array => [$product->id => "{$product->name} ({$product->sku})"]),
        ];
    }

    private function save(Post $post, Request $request, MediaStorage $media): Post
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['nullable', 'string', 'max:200', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('posts', 'slug')->ignore($post->id)],
            'excerpt' => ['nullable', 'string', 'max:300'],
            'body' => ['required', 'string', 'max:200000'],
            'featured_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_featured_image' => ['boolean'],
            'featured_image_alt' => ['nullable', 'string', 'max:200', Rule::requiredIf($request->hasFile('featured_image'))],
            'blog_category_id' => ['nullable', 'integer', Rule::exists('blog_categories', 'id')],
            'author_name' => ['nullable', 'string', 'max:100'],
            'status' => ['required', Rule::enum(ContentStatus::class)],
            'published_at' => ['nullable', 'date'],
            'tags' => ['nullable', 'string', 'max:500'],
            'product_ids' => ['nullable', 'array', 'max:12'],
            'product_ids.*' => ['integer', Rule::exists('products', 'id')],
            'seo_title' => ['nullable', 'string', 'max:70'],
            'meta_description' => ['nullable', 'string', 'max:160'],
        ], ['featured_image_alt.required' => 'Describe the image for screen readers and search engines.']);

        DB::transaction(function () use ($post, $request, $media, $validated): void {
            $post->fill(collect($validated)->except(['slug', 'featured_image', 'remove_featured_image', 'tags', 'product_ids'])->all());
            $post->slug = filled($validated['slug'] ?? null) ? $validated['slug'] : ($post->slug ?: SlugGenerator::unique(Post::class, $validated['title'], $post->id));
            $post->author_id ??= $request->user()->id;

            if ($post->status === ContentStatus::Published && $post->published_at === null) {
                $post->published_at = now();
            }

            if ($request->boolean('remove_featured_image')) {
                $post->featured_image_url = null;
            }

            if ($request->hasFile('featured_image')) {
                $stored = $media->store($request->file('featured_image'), 'blog');
                $post->featured_image_url = str_starts_with($stored->url, 'http') ? $stored->url : asset($stored->url);
            }

            $post->save();
            $post->tags()->sync($this->tagIds((string) ($validated['tags'] ?? '')));
            $post->products()->sync($validated['product_ids'] ?? []);
        });

        $this->audit->log('content.post_saved', $post, "Saved article {$post->slug} (".($post->isScheduled() ? 'scheduled' : $post->status->label()).').');

        return $post;
    }

    /**
     * Comma-separated tag names, created as needed.
     *
     * @return array<int, int>
     */
    private function tagIds(string $tags): array
    {
        return collect(explode(',', $tags))
            ->map(fn (string $name): string => trim(mb_substr($name, 0, 60)))
            ->filter(fn (string $name): bool => $name !== '' && Str::slug($name) !== '')
            ->unique(fn (string $name): string => Str::slug($name))
            ->take(15)
            ->map(fn (string $name): int => BlogTag::query()->firstOrCreate(['slug' => Str::slug($name)], ['name' => $name])->id)
            ->values()
            ->all();
    }
}
