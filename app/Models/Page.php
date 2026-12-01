<?php

namespace App\Models;

use App\Enums\ContentStatus;
use App\Support\SafeMarkdown;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * An editable static page. Built-in pages (About, Shipping, ...) fall back to
 * their template text until a published version exists here.
 */
#[Fillable([
    'slug', 'title', 'excerpt', 'body', 'featured_image_url', 'featured_image_alt', 'seo_title',
    'meta_description', 'status', 'published_at', 'updated_by',
])]
class Page extends Model
{
    /**
     * Built-in pages: slug => [route name, default title].
     *
     * @var array<string, array{0: string, 1: string}>
     */
    public const array BUILT_IN = [
        'about' => ['pages.about', 'About us'],
        'contact' => ['pages.contact', 'Contact us'],
        'faq' => ['pages.faq', 'Frequently asked questions'],
        'shipping' => ['pages.shipping', 'Shipping information'],
        'returns' => ['pages.returns', 'Returns and refunds'],
        'privacy' => ['pages.privacy', 'Privacy policy'],
        'terms' => ['pages.terms', 'Terms and conditions'],
        'warranty' => ['pages.warranty', 'Warranty information'],
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['status' => ContentStatus::class, 'published_at' => 'datetime'];
    }

    /**
     * Published, and its publication date has arrived.
     *
     * @param  Builder<Page>  $query
     */
    #[Scope]
    protected function live(Builder $query): void
    {
        $query->where('status', ContentStatus::Published)->where(fn (Builder $query) => $query->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    public function isLive(): bool
    {
        return $this->status === ContentStatus::Published && ($this->published_at === null || $this->published_at->isPast());
    }

    public function isBuiltIn(): bool
    {
        return array_key_exists($this->slug, self::BUILT_IN);
    }

    public function url(): string
    {
        return $this->isBuiltIn() ? route(self::BUILT_IN[$this->slug][0]) : route('pages.show', $this->slug);
    }

    public function html(): string
    {
        return SafeMarkdown::render($this->body);
    }
}
