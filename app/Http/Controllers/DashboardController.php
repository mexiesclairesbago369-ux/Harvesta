<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Queries\DashboardMetrics;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(DashboardMetrics $metrics): View
    {
        return view('dashboard', [
            'kpis' => $metrics->kpis(),
            'hasSales' => $metrics->hasSales(),
            'monthly' => $metrics->monthlySeries(),
            'daily' => $metrics->dailySeries(),
            'categories' => $metrics->categoryBreakdown(),
            'topProducts' => $metrics->topProducts(),
            'paymentMix' => $metrics->paymentMix(),
            'lowStock' => $metrics->lowStockProducts(),
            'utang' => $metrics->topUtangBalances(),
            'recentSales' => $metrics->recentSales(),
        ]);
    }
}
