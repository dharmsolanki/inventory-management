<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user  = $request->user();
        $today = now()->toDateString();

        $lowStockQuery = $user->products()
            ->where('is_active', true)
            ->where('low_stock_alert', '>', 0)
            ->whereColumn('stock_qty', '<=', 'low_stock_alert');

        $todayInvoices = $user->invoices()
            ->where('invoice_date', $today)
            ->where('status', 'active');

        return view('dashboard', [
            'productCount'  => $user->products()->count(),
            'customerCount' => $user->customers()->count(),
            'todaySales'    => (float) (clone $todayInvoices)->sum('total'),
            'todayBills'    => (clone $todayInvoices)->count(),
            'lowStockCount' => (clone $lowStockQuery)->count(),
            'lowStock'      => (clone $lowStockQuery)->orderBy('stock_qty')->limit(10)->get(),
            'recent'        => $user->invoices()->orderByDesc('id')->limit(5)->get(),
        ]);
    }
}