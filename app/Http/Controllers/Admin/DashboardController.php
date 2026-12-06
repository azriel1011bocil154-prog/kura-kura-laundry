<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        protected DashboardService $dashboardService
    ) {}

    /**
     * Menampilkan halaman Dashboard Operasional khusus Admin.
     */
    public function index(): View
    {
        $dashboardData = $this->dashboardService->getAdminDashboardData();

        return view('admin.dashboard', [
            'pageTitle' => 'Dashboard Operasional',
            'pageSubtitle' => 'Pantau antrean cucian, status pesanan, dan stok bahan harian.',
            'summary' => $dashboardData['summary'],
            'processingOrders' => $dashboardData['processing_orders'],
            'recentTransactions' => $dashboardData['recent_transactions'],
            'stockItems' => $dashboardData['stock_items'],
        ]);
    }
}
