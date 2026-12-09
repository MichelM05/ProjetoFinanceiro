<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardService $dashboard)
    {
        $month = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('mes'))
            ? CarbonImmutable::createFromFormat('!Y-m', $request->query('mes'))
            : CarbonImmutable::now()->startOfMonth();

        return view('dashboard', ['d' => $dashboard->forMonth($month)]);
    }
}
