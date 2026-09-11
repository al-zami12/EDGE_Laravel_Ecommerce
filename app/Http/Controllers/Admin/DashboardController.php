<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        return view('admin.dashboard', [
            'productCount' => Product::query()->count(),
            'activeProductCount' => Product::query()->active()->count(),
            'categoryCount' => Category::query()->count(),
            'orderCount' => Order::query()->count(),
            'pendingOrderCount' => Order::query()->where('status', Order::STATUS_PENDING)->count(),
            'recentOrders' => Order::query()->with('user')->latest()->take(5)->get(),
        ]);
    }
}
