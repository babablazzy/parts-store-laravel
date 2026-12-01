<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\Admin\DashboardStatistics;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(DashboardStatistics $statistics): View
    {
        $withListData = ['brand:id,name', 'primaryImage'];

        return view('admin.dashboard', [
            'stats' => $statistics->summary(),
            'recentProducts' => Product::query()->with($withListData)->latest('created_at')->latest('id')->limit(5)->get(),
            'recentlyUpdated' => Product::query()->with($withListData)->latest('updated_at')->latest('id')->limit(5)->get(),
            'lowStockProducts' => Product::query()->with($withListData)->where(fn ($query) => $query->lowStock()->orWhere->outOfStock())
                ->orderBy('stock_quantity')->limit(8)->get(),
        ]);
    }
}
