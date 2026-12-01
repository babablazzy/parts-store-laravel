<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Page;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View as ViewFactory;
use Illuminate\View\View;

/**
 * Information pages. A page published in Admin → Pages replaces the built-in
 * template text; Contact and FAQ keep their built-in parts (contact channels,
 * questions) and show the edited text as an introduction.
 */
class StaticPageController extends Controller
{
    /**
     * Built-in pages whose templates contain functional parts that stay visible.
     *
     * @var array<int, string>
     */
    private const array KEEP_TEMPLATE = ['contact', 'faq'];

    public function builtIn(Request $request): View
    {
        $slug = (string) $request->route()->defaults['slug'];
        $page = $this->livePage($slug);
        $template = "storefront.pages.{$slug}";

        if ($page !== null && ! in_array($slug, self::KEEP_TEMPLATE, true)) {
            return view('storefront.pages.cms', ['page' => $page]);
        }

        abort_unless(ViewFactory::exists($template), 404);
        ViewFactory::share('cmsPage', $page);

        return view($template);
    }

    public function show(string $slug): View
    {
        abort_if(array_key_exists($slug, Page::BUILT_IN), 404);

        $page = $this->livePage($slug);
        abort_if($page === null, 404);

        return view('storefront.pages.cms', ['page' => $page]);
    }

    private function livePage(string $slug): ?Page
    {
        return Page::query()->live()->where('slug', $slug)->first();
    }
}
