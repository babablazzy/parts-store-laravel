<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\BlogCategory;
use App\Models\BlogTag;
use App\Models\Post;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Repair guides and articles. Drafts and scheduled posts are hidden from
 * shoppers; staff who can manage content may preview them.
 */
class BlogController extends Controller
{
    public function index(): View
    {
        return view('storefront.blog.index', [
            'posts' => $this->listing(),
            'categories' => $this->categories(),
            'heading' => 'Repair guides and articles',
            'intro' => 'Practical guides to identifying TV panels, boards, backlights and components, from the '.config('store.name').' team.',
            'context' => null,
        ]);
    }

    public function category(BlogCategory $category): View
    {
        $posts = $this->listing(fn (Builder $query) => $query->where('blog_category_id', $category->id));
        abort_if($posts->total() === 0, 404);

        return view('storefront.blog.index', [
            'posts' => $posts,
            'categories' => $this->categories(),
            'heading' => $category->name,
            'intro' => $category->description,
            'context' => $category,
            'seoTitle' => $category->seo_title,
            'seoDescription' => $category->meta_description,
        ]);
    }

    /**
     * Tag listings help readers but are thin for search engines, so they are noindex.
     */
    public function tag(BlogTag $tag): View
    {
        $posts = $this->listing(fn (Builder $query) => $query->whereHas('tags', fn (Builder $tags) => $tags->whereKey($tag->id)));
        abort_if($posts->total() === 0, 404);

        return view('storefront.blog.index', [
            'posts' => $posts,
            'categories' => $this->categories(),
            'heading' => "Articles tagged “{$tag->name}”",
            'intro' => null,
            'context' => $tag,
            'noindex' => true,
        ]);
    }

    public function show(Request $request, Post $post): View
    {
        $isPreview = ! $post->isLive();
        abort_if($isPreview && ! Gate::allows('manage-content'), 404);

        $post->load(['category', 'tags', 'author:id,name', 'products' => fn ($query) => $query->published()->withCardData()]);

        return view('storefront.blog.show', [
            'post' => $post,
            'isPreview' => $isPreview,
            'related' => Post::query()->live()
                ->whereKeyNot($post->id)
                ->when($post->blog_category_id, fn (Builder $query) => $query->where('blog_category_id', $post->blog_category_id))
                ->latest('published_at')
                ->limit(3)
                ->get(['id', 'title', 'slug', 'excerpt', 'published_at', 'reading_minutes', 'featured_image_url', 'featured_image_alt']),
        ]);
    }

    /**
     * @param  (callable(Builder<Post>): mixed)|null  $scope
     * @return LengthAwarePaginator<int, Post>
     */
    private function listing(?callable $scope = null): LengthAwarePaginator
    {
        return Post::query()
            ->live()
            ->with('category:id,name,slug')
            ->when($scope, $scope)
            ->latest('published_at')
            ->paginate(9)
            ->withQueryString();
    }

    /**
     * Categories that have at least one live article.
     *
     * @return Collection<int, BlogCategory>
     */
    private function categories(): Collection
    {
        return BlogCategory::query()->whereHas('posts', fn (Builder $query) => $query->live())->orderBy('name')->get(['id', 'name', 'slug']);
    }
}
