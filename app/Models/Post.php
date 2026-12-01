<?php

namespace App\Models;

use App\Enums\ContentStatus;
use App\Support\SafeMarkdown;
use Database\Factories\PostFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A blog article. "Published" with a future date means scheduled.
 */
#[Fillable([
    'title', 'slug', 'excerpt', 'body', 'featured_image_url', 'featured_image_alt', 'blog_category_id', 'author_id',
    'author_name', 'status', 'published_at', 'seo_title', 'meta_description', 'reading_minutes',
])]
class Post extends Model
{
    /** @use HasFactory<PostFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::saving(fn (Post $post) => $post->reading_minutes = SafeMarkdown::readingMinutes($post->body));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['status' => ContentStatus::class, 'published_at' => 'datetime', 'reading_minutes' => 'integer'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Published and its publication time has arrived.
     *
     * @param  Builder<Post>  $query
     */
    #[Scope]
    protected function live(Builder $query): void
    {
        $query->where('status', ContentStatus::Published)->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    public function isLive(): bool
    {
        return $this->status === ContentStatus::Published && $this->published_at !== null && $this->published_at->isPast();
    }

    public function isScheduled(): bool
    {
        return $this->status === ContentStatus::Published && $this->published_at !== null && $this->published_at->isFuture();
    }

    /**
     * @return BelongsTo<BlogCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(BlogCategory::class, 'blog_category_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * @return BelongsToMany<BlogTag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(BlogTag::class);
    }

    /**
     * @return BelongsToMany<Product, $this>
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class);
    }

    public function authorName(): string
    {
        return $this->author_name ?: ($this->author?->name ?? config('store.name'));
    }

    public function html(): string
    {
        return SafeMarkdown::render($this->body);
    }

    public function seoTitleText(): string
    {
        return $this->seo_title ?: $this->title;
    }

    public function seoDescriptionText(): string
    {
        return $this->meta_description ?: ($this->excerpt ?: str(strip_tags($this->html()))->squish()->limit(155)->toString());
    }
}
