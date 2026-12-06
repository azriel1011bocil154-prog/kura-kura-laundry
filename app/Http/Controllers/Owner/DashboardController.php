<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        protected DashboardService $dashboardService
    ) {}

    /**
     * Menampilkan halaman Dashboard khusus Owner (Pemilik Usaha).
     */
    public function index(): View
    {
        $dashboardData = $this->dashboardService->getOwnerDashboardData();

        return view('owner.dashboard', [
            'pageTitle' => 'Dashboard Owner',
            'pageSubtitle' => 'Ringkasan performa keuangan, operasional, dan inventaris Kura Kura Laundry.',
            'summary' => $dashboardData['summary'],
            'revenueChart' => $dashboardData['revenue_chart'],
            'recentTransactions' => $dashboardData['recent_transactions'],
            'lowStockItems' => $dashboardData['low_stock_items'],
        ]);
    }
}
